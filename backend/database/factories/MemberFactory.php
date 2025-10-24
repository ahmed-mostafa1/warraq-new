<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    /**
     * Static dataset to keep generated members deterministic and Arabic-friendly.
     *
     * @var array<int, array<string, string>>
     */
    protected static array $people = [
        ['name' => 'محمد الهواري', 'gender' => 'male'],
        ['name' => 'سارة إبراهيم', 'gender' => 'female'],
        ['name' => 'أحمد يوسف', 'gender' => 'male'],
        ['name' => 'ليلى محمود', 'gender' => 'female'],
        ['name' => 'خالد منصور', 'gender' => 'male'],
        ['name' => 'منى حسن', 'gender' => 'female'],
        ['name' => 'طارق علاء', 'gender' => 'male'],
        ['name' => 'أمينة فؤاد', 'gender' => 'female'],
        ['name' => 'هشام كامل', 'gender' => 'male'],
        ['name' => 'نجلاء عبد القادر', 'gender' => 'female'],
    ];

    /**
     * Units used across seed data.
     *
     * @var array<int, string>
     */
    protected static array $units = [
        'وراق الحضر',
        'وراق العرب',
        'جزيرة محمد',
        'طناش',
        'عزبة المفتي',
        'عزبة الخﻻيفة',
    ];

    /**
     * Membership types referenced by the front-end.
     *
     * @var array<int, string|null>
     */
    protected static array $membershipTypes = [
        'regular',
        'committee',
        'divisionSecretary',
        'assistantSecretary',
        'organizationSecretary',
        'assistantSecretary',
        'baseUnitSecretary',
        'baseUnitAssistantSecretary',
        'baseUnitOrganizationSecretary',
        'baseUnitSecretaryGeneral',
    ];

    /**
     * Sequence counter to keep national IDs unique yet deterministic.
     */
    protected static int $sequence = 0;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $person = self::$people[self::$sequence % count(self::$people)];
        $unit = $this->faker->randomElement(self::$units);
        $membershipType = $this->faker->randomElement(self::$membershipTypes);
        $status = $this->faker->randomElement([
            'active', 'active', 'active', 'inactive',
        ]);
        $financialSupport = $this->faker->boolean(30);

        $index = ++self::$sequence;
        // $hasNationalId = $index % 6 !== 0; // leave some members without national IDs
        $nationalId =(string) (298000000000 + $index);

        return [
            'name' => $person['name'],
            'national_id' => $nationalId,
            'gender' => $person['gender'],
            'dob' => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'phone' => '01' . $this->faker->numberBetween(0, 9) . $this->faker->numerify('###########'),
            'address' => $this->faker->streetAddress(),
            'unit' => $unit,
            'membership_type' => $membershipType,
            'status' => $status,
            'financial_support' => $financialSupport,
            'notes' => $this->faker->boolean(40) ? $this->faker->sentence(6) : null,
        ];
    }
}
