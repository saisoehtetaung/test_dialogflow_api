<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\FormField;
use Illuminate\Database\Seeder;

class FormFieldSeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Exporters', 'Importers', 'Wholesalers', 'Department stores',
            'Supermarkets/convenience stores', 'Other retailers (liquor stores, butcher shops, greengrocers, fishmongers, etc.)',
            'Mail-order businesses', 'Restaurants', 'Hotels', 'Catering companies',
            'Meat manufacturers', 'Agricultural product manufacturers', 'Seafood manufacturers',
            'Liquor manufacturers', 'Food and beverage manufacturers', 'Other food manufacturers',
            'Producers/agricultural cooperatives', 'Logistics/warehousing',
            'Import/export support/consulting',
            'Government agencies/local authorities/industry associations', 'Embassies/consulates',
        ];

        $fields = [
            ['full_name',     'Full Name',                 FieldType::Text,     true,  255,  null,                                                'Your full name as it should appear on your badge. Must not be empty.'],
            ['company',       'Company',                   FieldType::Text,     false, 255,  null,                                                'The company you work for or represent. Can be left blank.'],
            ['industry',      'Industry',                  FieldType::Select,   false, null, $industries,                                        'Select your industry from the predefined list.'],
            ['department',    'Department',                FieldType::Text,     false, 255,  null,                                                'Your department within the company (e.g., "Sales", "Marketing", "IT").'],
            ['post',          'Post',                      FieldType::Text,     false, 255,  null,                                                'Your job title or position (e.g., "Manager", "Director", "Engineer").'],
            ['post_code',     'Post Code',                 FieldType::Text,     false, 20,   null,                                                'Your postal/ZIP code. Alphanumeric format accepted.'],
            ['address',       'Address',                   FieldType::Textarea, false, 500,  null,                                                'Your mailing address. Can include street, city, state/province.'],
            ['phone_number',  'Phone Number',              FieldType::Tel,      false, 50,   null,                                                'Your contact phone number. Include country code if international.'],
            ['email',         'Email',                     FieldType::Email,    true,  255,  null,                                                'Your email address for confirmation and updates.'],
            ['password',      'Password',                  FieldType::Password, true,  255,  null,                                                'Create a password for your registration. Must be at least 6 characters long.'],
            ['opt_out',       'Opt-out checkbox',          FieldType::Checkbox, false, null, null,                                                'Check this box if you do NOT wish to receive information about exhibitions, seminars, and related services via direct mail, email, etc.'],
            ['category',      'Category at Reception',     FieldType::Select,   false, null, ['Visitor', 'Exhibitor', 'Press', 'VIP'],              'Select your application type from the dropdown list.'],
            ['organization',  'Responsible Organization',  FieldType::Select,   false, null, ['Organizer', 'Co-organizer', 'Sponsor', 'Partner'],  'Select the responsible organization from the dropdown list.'],
        ];

        $order = 10;
        foreach ($fields as [$name, $label, $type, $required, $maxLength, $options, $helpText]) {
            FormField::updateOrCreate(
                ['name' => $name],
                [
                    'label' => $label,
                    'type' => $type,
                    'required' => $required,
                    'max_length' => $maxLength,
                    'options' => $options,
                    'help_text' => $helpText,
                    'order' => $order,
                    'is_active' => true,
                ]
            );
            $order += 10;
        }
    }
}
