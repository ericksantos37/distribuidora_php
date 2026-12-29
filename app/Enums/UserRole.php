<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Employee = 'employee';
    case Admin = 'admin';
}
