<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\CollectionCenter;
use App\Models\CollectionCenterTestPrice;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SampleType;
use App\Models\Test;
use App\Models\TubeType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::create(['name' => 'admin', 'label' => 'Lab Administrator']);
        $partnerRole = Role::create(['name' => 'collection_center', 'label' => 'Collection Center']);

        $permissions = [
            ['users.manage', 'Manage Users & Roles', 'users'],
            ['centers.manage', 'Manage Collection Centers', 'centers'],
            ['centers.view_own', 'View Own Center Profile', 'centers'],
            ['categories.manage', 'Manage Categories', 'masters'],
            ['categories.view', 'View Categories', 'masters'],
            ['sample_types.manage', 'Manage Sample Types', 'masters'],
            ['sample_types.view', 'View Sample Types', 'masters'],
            ['tube_types.manage', 'Manage Tube Types', 'masters'],
            ['tube_types.view', 'View Tube Types', 'masters'],
            ['tests.manage', 'Manage Tests', 'masters'],
            ['tests.view', 'View Tests', 'masters'],
            ['bookings.view_all', 'View All Bookings', 'bookings'],
            ['bookings.update_all', 'Update All Bookings', 'bookings'],
            ['bookings.view_own', 'View Own Bookings', 'bookings'],
            ['bookings.create', 'Create Bookings', 'bookings'],
            ['bookings.update_own', 'Update Own Bookings', 'bookings'],
            ['bookings.cancel_own', 'Cancel Own Bookings', 'bookings'],
            ['reports.view_all', 'View All Reports', 'reports'],
            ['reports.view_own', 'View Own Reports', 'reports'],
        ];

        $permissionModels = collect($permissions)->map(fn ($p) => Permission::create([
            'name' => $p[0],
            'label' => $p[1],
            'group' => $p[2],
        ]));

        $partnerRole->permissions()->attach(
            $permissionModels->whereIn('name', [
                'centers.view_own',
                'categories.view',
                'sample_types.view',
                'tube_types.view',
                'tests.view',
                'bookings.view_own',
                'bookings.create',
                'bookings.update_own',
                'bookings.cancel_own',
                'reports.view_own',
            ])->pluck('id')
        );

        User::create([
            'role_id' => $adminRole->id,
            'name' => 'Lab Admin',
            'email' => 'admin@lab.example',
            'password' => Hash::make('Admin@123'),
            'is_active' => true,
        ]);

        $center = CollectionCenter::create([
            'center_name' => 'Mediyara Diagnostics — Demo Clinic',
            'owner_name' => 'Demo Owner',
            'phone' => '9876543210',
            'email' => 'partner@clinic.com',
            'address' => '123 Demo Street, Mumbai',
            'plain_password' => 'Partner@123',
            'is_active' => true,
        ]);

        User::create([
            'role_id' => $partnerRole->id,
            'name' => $center->center_name,
            'email' => 'partner@clinic.com',
            'password' => Hash::make('Partner@123'),
            'collection_center_id' => $center->id,
            'is_active' => true,
        ]);

        $haematology = Category::create(['name' => 'Haematology']);
        $biochemistry = Category::create(['name' => 'Biochemistry']);
        Category::create(['name' => 'Hormones']);

        $blood = SampleType::create(['name' => 'Blood']);
        $edta = TubeType::create(['name' => 'EDTA']);
        $plain = TubeType::create(['name' => 'Plain']);

        $tests = [
            Test::create([
                'test_name' => 'Complete Blood Count',
                'category_id' => $haematology->id,
                'mrp' => 350,
                'sample_type_id' => $blood->id,
                'tube_type_id' => $edta->id,
                'is_fasting_required' => false,
                'tat_hours' => 8,
            ]),
            Test::create([
                'test_name' => 'Lipid Profile',
                'category_id' => $biochemistry->id,
                'mrp' => 700,
                'sample_type_id' => $blood->id,
                'tube_type_id' => $plain->id,
                'is_fasting_required' => true,
                'tat_hours' => 12,
            ]),
            Test::create([
                'test_name' => 'HbA1c',
                'category_id' => $biochemistry->id,
                'mrp' => 550,
                'sample_type_id' => $blood->id,
                'tube_type_id' => $edta->id,
                'is_fasting_required' => false,
                'tat_hours' => 24,
            ]),
            Test::create([
                'test_name' => 'Thyroid Profile',
                'category_id' => Category::where('name', 'Hormones')->value('id'),
                'mrp' => 700,
                'sample_type_id' => $blood->id,
                'tube_type_id' => $plain->id,
                'is_fasting_required' => false,
                'tat_hours' => 24,
            ]),
        ];

        $centerPrices = [250, 500, 400, 500];
        foreach ($tests as $i => $test) {
            CollectionCenterTestPrice::create([
                'collection_center_id' => $center->id,
                'test_id' => $test->id,
                'center_price' => $centerPrices[$i],
            ]);
        }

        $this->seedBooking($center, $tests, 'MY-10293', BookingStatus::Reported, [
            'patient_name' => 'Asha Patel',
            'patient_age' => 34,
            'patient_gender' => 'F',
            'patient_phone' => '9876500001',
            'referred_by' => 'Dr. Mehta',
        ], [0, 1], now()->subDays(5), now()->subDays(4));

        $this->seedBooking($center, $tests, 'MY-10294', BookingStatus::InLab, [
            'patient_name' => 'Ravi Kumar',
            'patient_age' => 45,
            'patient_gender' => 'M',
            'patient_phone' => '9876500002',
            'referred_by' => 'Dr. Shah',
        ], [2], now()->subDays(2), now()->subDay());
    }

    private function seedBooking(
        CollectionCenter $center,
        array $tests,
        string $bookingNo,
        BookingStatus $status,
        array $patient,
        array $testIndexes,
        $bookedAt,
        $collectedAt
    ): void {
        $items = collect($testIndexes)->map(function ($idx) use ($tests, $center) {
            $test = $tests[$idx];
            $price = CollectionCenterTestPrice::where('collection_center_id', $center->id)
                ->where('test_id', $test->id)
                ->first();

            return [
                'test_id' => $test->id,
                'test_name' => $test->test_name,
                'mrp' => $test->mrp,
                'center_price' => $price->center_price,
                'line_amount' => $price->center_price,
                'sample_type_id' => $test->sample_type_id,
                'tube_type_id' => $test->tube_type_id,
                'tat_hours' => $test->tat_hours,
                'is_fasting_required' => $test->is_fasting_required,
            ];
        });

        $booking = Booking::create([
            'booking_no' => $bookingNo,
            'collection_center_id' => $center->id,
            'patient_name' => $patient['patient_name'],
            'patient_age' => $patient['patient_age'],
            'patient_gender' => $patient['patient_gender'],
            'patient_phone' => $patient['patient_phone'],
            'referred_by' => $patient['referred_by'],
            'status' => $status,
            'total_amount' => $items->sum('line_amount'),
            'booked_at' => $bookedAt,
            'collected_at' => $collectedAt,
        ]);

        $booking->items()->createMany($items->toArray());
    }
}
