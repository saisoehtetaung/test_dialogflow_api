<?php

namespace App\Dao;

use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Google Cloud API အတွက် ADC (Application Default Credentials) token ယူပြီး HTTP client ပြင်ဆင်ပေးသည်.
 */
class GoogleAuthDao
{
    public function projectId(): string
    {
        $projectId = config('services.google_dialogflow.project_id');

        if (! is_string($projectId) || $projectId === '') {
            throw new RuntimeException('Dialogflow is not configured. Set GOOGLE_CLOUD_PROJECT_ID in .env.');
        }

        return $projectId;
    }

    public function quotaProject(): ?string
    {
        $quotaProject = config('services.google_dialogflow.quota_project');

        return is_string($quotaProject) && $quotaProject !== '' ? $quotaProject : null;
    }

    public function fetchAccessToken(): ?string
    {
        $quotaProject = $this->quotaProject();

        // gcloud ADC user credentials အတွက် quota project လိုအပ်သည်
        if ($quotaProject !== null) {
            putenv('GOOGLE_CLOUD_QUOTA_PROJECT='.$quotaProject);
        }

        $client = new GoogleClient();
        $client->useApplicationDefaultCredentials();
        $client->addScope('https://www.googleapis.com/auth/cloud-platform');

        if ($quotaProject !== null) {
            $client->setConfig('quota_project', $quotaProject);
        }

        $token = $client->fetchAccessTokenWithAssertion();

        return $token['access_token'] ?? null;
    }

    /**
     * @return \Illuminate\Http\Client\PendingRequest
     */
    public function httpClient()
    {
        $accessToken = $this->fetchAccessToken();

        if ($accessToken === null) {
            throw new RuntimeException('Failed to obtain Google access token. Run gcloud auth application-default login.');
        }

        $timeout = (int) config('services.google_dialogflow.timeout_seconds', 90);
        $http = Http::withToken($accessToken)->acceptJson()->timeout($timeout);

        $quotaProject = $this->quotaProject();
        if ($quotaProject !== null) {
            // Dialogflow billing/quota ကို ဤ project ဖြင့် သတ်မှတ်သည်
            $http = $http->withHeaders(['X-Goog-User-Project' => $quotaProject]);
        }

        return $http;
    }
}
