<?php

namespace App\Properties\Http\Requests;

class UpdatePropertyRequest extends StorePropertyRequest
{
    // Same validation contract as creation; ownership is enforced in PropertyService.
}
