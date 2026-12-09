<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case SupportStaff = 'support_staff';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin / Manager',
            self::SupportStaff => 'Support Staff',
            self::Customer => 'Customer',
        };
    }

    /**
     * Roles permitted to log into the Filament admin panel.
     *
     * @return list<string>
     */
    public static function staffRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::Admin->value,
            self::SupportStaff->value,
        ];
    }
}
