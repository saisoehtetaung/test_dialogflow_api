<?php

namespace App\Enums;

enum Occupation: string
{
    case CompanyExecutivesDirectors = 'Company executives/directors';
    case CompanyEmployeeCivilServant = 'Company employee / Civil servant';
    case SoleProprietor = 'Sole proprietor';
    case FullTimeInvestor = 'Full-time investor';
    case CorporateInvestors = 'Corporate investors';
    case HousewifeHousehusband = 'Housewife/Househusband';
    case RetiredPersons = 'Retired persons';
    case Student = 'student';
    case Others = 'others';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
