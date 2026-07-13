<?php

namespace Database\Factories;

use App\Models\User;
use App\Properties\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /** Curated, type-appropriate sample images (Unsplash). */
    private const IMAGES = [
        'house' => [
            'https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=900&q=70',
            'https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=900&q=70',
            'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=900&q=70',
        ],
        'apartment' => [
            'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=900&q=70',
            'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=900&q=70',
        ],
        'condo' => [
            'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=900&q=70',
            'https://images.unsplash.com/photo-1493809842364-78817add7ffb?w=900&q=70',
        ],
        'land' => [
            'https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=900&q=70',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=900&q=70',
            'https://images.unsplash.com/photo-1499529112087-3cb3b73cec95?w=900&q=70',
        ],
        'commercial' => [
            'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=900&q=70',
            'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=900&q=70',
        ],
    ];

    /** Kerala cities paired with representative PIN code prefixes. */
    private const KERALA_CITIES = [
        ['Thiruvananthapuram', '695'],
        ['Kochi', '682'],
        ['Kozhikode', '673'],
        ['Thrissur', '680'],
        ['Kollam', '691'],
        ['Kottayam', '686'],
        ['Alappuzha', '688'],
        ['Palakkad', '678'],
        ['Kannur', '670'],
        ['Munnar', '685'],
        ['Wayanad', '673'],
    ];

    private const KERALA_AREAS = [
        'Marine Drive', 'MG Road', 'Kowdiar', 'Panampilly Nagar', 'Vyttila',
        'Edappally', 'Kovalam', 'Fort Kochi', 'Sasthamangalam', 'Pattom', 'Vellayambalam',
    ];

    public function definition(): array
    {
        $type = fake()->randomElement(['house', 'apartment', 'condo', 'land', 'commercial']);
        [$city, $pinPrefix] = fake()->randomElement(self::KERALA_CITIES);
        $isLand = $type === 'land';

        return [
            'agent_id' => User::factory(),
            'title' => $city.' '.fake()->randomElement(
                $isLand ? ['Residential Plot', 'Garden Land', 'Riverside Plot', 'Hillview Land']
                        : ['Villa', 'Residence', 'Apartment', 'Homestay', 'Estate']
            ),
            'description' => fake()->paragraphs(3, true),
            'image_url' => fake()->randomElement(self::IMAGES[$type]),
            'type' => $type,
            'listing_type' => fake()->randomElement(['sale', 'rent']),
            'status' => fake()->randomElement(['available', 'available', 'available', 'pending', 'sold']),
            // Prices in Indian Rupees.
            'price' => $isLand
                ? fake()->numberBetween(15_00_000, 2_50_00_000)
                : fake()->numberBetween(35_00_000, 8_50_00_000),
            'address' => fake()->buildingNumber().', '.fake()->randomElement(self::KERALA_AREAS),
            'city' => $city,
            'state' => 'Kerala',
            'zip' => $pinPrefix.fake()->numerify('###'),
            'bedrooms' => $isLand ? 0 : fake()->numberBetween(1, 6),
            'bathrooms' => $isLand ? 0 : fake()->numberBetween(1, 5),
            'area_sqft' => $isLand ? fake()->numberBetween(2000, 43560) : fake()->numberBetween(600, 6000),
            'latitude' => fake()->latitude(8.2, 12.8),   // Kerala bounding box
            'longitude' => fake()->longitude(74.8, 77.4),
        ];
    }
}
