<?php

namespace Database\Seeders;

use App\Models\Bus;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Operator;
use App\Models\Route;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\TripStop;
use App\Services\SeatMapGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BangladeshTransportSeeder extends Seeder
{
    private const SCHEDULE_DAYS = 90;

    public function run(): void
    {
        $locations = Location::query()->get()->keyBy('slug');
        if ($locations->isEmpty()) {
            $this->call(LocationSeeder::class);
            $locations = Location::query()->get()->keyBy('slug');
        }

        $seatGenerator = app(SeatMapGenerator::class);

        $operators = $this->seedOperators();
        $counters = $this->seedCounters($operators, $locations);
        $buses = $this->seedBuses($operators, $seatGenerator);
        $routes = $this->seedRoutes($operators, $locations);

        $this->seedThreeMonthSchedules($routes, $buses, $counters);
    }

    private function seedOperators(): array
    {
        $definitions = [
            'hanif-enterprise' => [
                'name' => 'Hanif Enterprise',
                'trade_license' => 'TL-BD-1001',
                'phone' => '01700000001',
                'email' => 'info@hanif.soforseat.test',
                'commission_rate' => 5.00,
            ],
            'shohagh-paribahan' => [
                'name' => 'Shohagh Paribahan',
                'trade_license' => 'TL-BD-1002',
                'phone' => '01700000011',
                'email' => 'info@shohagh.soforseat.test',
                'commission_rate' => 5.50,
            ],
            'green-line-paribahan' => [
                'name' => 'Green Line Paribahan',
                'trade_license' => 'TL-BD-1003',
                'phone' => '01700000021',
                'email' => 'info@greenline.soforseat.test',
                'commission_rate' => 6.00,
            ],
            'ena-transport' => [
                'name' => 'Ena Transport',
                'trade_license' => 'TL-BD-1004',
                'phone' => '01700000031',
                'email' => 'info@ena.soforseat.test',
                'commission_rate' => 5.00,
            ],
            'soudia-coach' => [
                'name' => 'Soudia Coach Service',
                'trade_license' => 'TL-BD-1005',
                'phone' => '01700000041',
                'email' => 'info@soudia.soforseat.test',
                'commission_rate' => 5.00,
            ],
            'desh-travels' => [
                'name' => 'Desh Travels',
                'trade_license' => 'TL-BD-1006',
                'phone' => '01700000051',
                'email' => 'info@deshtravels.soforseat.test',
                'commission_rate' => 5.00,
            ],
        ];

        $operators = [];
        foreach ($definitions as $slug => $data) {
            $operators[$slug] = Operator::updateOrCreate(
                ['slug' => $slug],
                array_merge($data, ['status' => 'approved']),
            );
        }

        return $operators;
    }

    private function seedCounters(array $operators, $locations): array
    {
        $cityCounters = [
            'dhaka' => [
                ['name' => 'Gabtoli Main Counter', 'address' => 'Gabtoli Bus Terminal, Mirpur Road, Dhaka', 'phone' => '01710001001'],
                ['name' => 'Kalyanpur Counter', 'address' => 'Kalyanpur Bus Stand, Mirpur Road, Dhaka', 'phone' => '01710001002'],
                ['name' => 'Arambagh Terminal Counter', 'address' => 'Arambagh, Motijheel, Dhaka', 'phone' => '01710001003'],
                ['name' => 'Sayedabad Counter', 'address' => 'Sayedabad Bus Terminal, Jatrabari, Dhaka', 'phone' => '01710001004'],
                ['name' => 'Mohakhali Terminal Counter', 'address' => 'Mohakhali Intercity Terminal, Dhaka', 'phone' => '01710001005'],
            ],
            'chattogram' => [
                ['name' => 'Dampara Counter', 'address' => 'Dampara Police Line Road, Chattogram', 'phone' => '01810002001'],
                ['name' => 'AK Khan Gate Counter', 'address' => 'AK Khan Circle, Pahartali, Chattogram', 'phone' => '01810002002'],
            ],
            'coxs-bazar' => [
                ['name' => 'Kalatoli Dolphin More', 'address' => 'Kolatoli Beach Road, Cox\'s Bazar', 'phone' => '01810003001'],
                ['name' => 'Jhautala Main Counter', 'address' => 'Jhautala Main Road, Cox\'s Bazar', 'phone' => '01810003002'],
            ],
            'sylhet' => [
                ['name' => 'Kadamtali Terminal Counter', 'address' => 'Kadamtali Central Bus Terminal, Sylhet', 'phone' => '01710004001'],
                ['name' => 'Humayun Rashid Chattar', 'address' => 'Humayun Rashid Square, Sylhet', 'phone' => '01710004002'],
            ],
            'rajshahi' => [
                ['name' => 'Shiroil Bus Terminal', 'address' => 'Shiroil Station Road, Rajshahi', 'phone' => '01710005001'],
                ['name' => 'Railgate Counter', 'address' => 'Railgate Crossing, Rajshahi', 'phone' => '01710005002'],
            ],
            'khulna' => [
                ['name' => 'Royal More Counter', 'address' => 'Royal Intersection, Khulna', 'phone' => '01710006001'],
                ['name' => 'Sonadanga Terminal', 'address' => 'Sonadanga Bus Terminal, Khulna', 'phone' => '01710006002'],
            ],
            'rangpur' => [
                ['name' => 'Kamarpara Counter', 'address' => 'Kamarpara Bus Stand, Rangpur', 'phone' => '01710007001'],
                ['name' => 'Modern More Counter', 'address' => 'Modern Crossing, Rangpur', 'phone' => '01710007002'],
            ],
            'barishal' => [
                ['name' => 'Nathullabad Terminal', 'address' => 'Nathullabad Central Terminal, Barishal', 'phone' => '01710008001'],
                ['name' => 'Rupatali Counter', 'address' => 'Rupatali Bus Stand, Barishal', 'phone' => '01710008002'],
            ],
            'mymensingh' => [
                ['name' => 'Maskanda Terminal', 'address' => 'Maskanda Bus Terminal, Mymensingh', 'phone' => '01710009001'],
            ],
        ];

        $counters = [];
        foreach ($operators as $opSlug => $operator) {
            foreach ($cityCounters as $locSlug => $list) {
                $location = $locations->get($locSlug);
                if (! $location) {
                    continue;
                }

                foreach ($list as $item) {
                    $counter = Counter::updateOrCreate(
                        ['operator_id' => $operator->id, 'name' => $item['name']],
                        [
                            'location_id' => $location->id,
                            'address' => $item['address'],
                            'phone' => $item['phone'],
                            'is_active' => true,
                        ],
                    );

                    $counters[$opSlug][$locSlug][] = $counter;
                }
            }
        }

        return $counters;
    }

    private function seedBuses(array $operators, SeatMapGenerator $seatGenerator): array
    {
        $fleet = [
            'hanif-enterprise' => [
                'hino_non_ac' => ['name' => 'Hanif Hino 1J Chair Coach', 'reg' => 'DHA-METRO-BA-14-1101', 'type' => 'non_ac', 'layout' => '2x2', 'rows' => 10, 'last5' => true],
                'hyundai_ac' => ['name' => 'Hanif Hyundai Universe AC', 'reg' => 'DHA-METRO-BA-15-2201', 'type' => 'ac', 'layout' => '2x2', 'rows' => 9, 'last5' => false],
                'volvo_sleeper' => ['name' => 'Hanif Volvo B11R Sleeper', 'reg' => 'DHA-METRO-BA-15-3301', 'type' => 'sleeper', 'layout' => '2x1', 'rows' => 8, 'last5' => false],
            ],
            'shohagh-paribahan' => [
                'scania_ac' => ['name' => 'Shohagh Scania Business', 'reg' => 'DHA-METRO-BA-15-4101', 'type' => 'ac', 'layout' => '2x1', 'rows' => 9, 'last5' => false],
                'hino_non_ac' => ['name' => 'Shohagh Hino AK1J Chair', 'reg' => 'DHA-METRO-BA-14-4201', 'type' => 'non_ac', 'layout' => '2x2', 'rows' => 10, 'last5' => true],
                'double_decker' => ['name' => 'Shohagh Prestige Double Decker', 'reg' => 'DHA-METRO-BA-15-4301', 'type' => 'double_decker', 'layout' => '2x2', 'rows' => 12, 'last5' => false],
            ],
            'green-line-paribahan' => [
                'scania_ac' => ['name' => 'Green Line Scania Business', 'reg' => 'DHA-METRO-BA-15-5101', 'type' => 'ac', 'layout' => '2x1', 'rows' => 9, 'last5' => false],
                'double_decker' => ['name' => 'Green Line Double Decker', 'reg' => 'DHA-METRO-BA-15-5201', 'type' => 'double_decker', 'layout' => '2x2', 'rows' => 12, 'last5' => false],
                'sleeper' => ['name' => 'Green Line Luxury Sleeper', 'reg' => 'DHA-METRO-BA-15-5301', 'type' => 'sleeper', 'layout' => '2x1', 'rows' => 8, 'last5' => false],
            ],
            'ena-transport' => [
                'hyundai_ac' => ['name' => 'Ena Hyundai Universe AC', 'reg' => 'DHA-METRO-BA-15-6101', 'type' => 'ac', 'layout' => '2x2', 'rows' => 9, 'last5' => false],
                'hino_non_ac' => ['name' => 'Ena Hino 1J Non-AC', 'reg' => 'DHA-METRO-BA-14-6201', 'type' => 'non_ac', 'layout' => '2x2', 'rows' => 10, 'last5' => true],
            ],
            'soudia-coach' => [
                'mercedes_ac' => ['name' => 'Soudia Mercedes-Benz AC', 'reg' => 'CTG-METRO-BA-11-7101', 'type' => 'ac', 'layout' => '2x1', 'rows' => 9, 'last5' => false],
                'hino_non_ac' => ['name' => 'Soudia Non-AC Chair Coach', 'reg' => 'CTG-METRO-BA-11-7201', 'type' => 'non_ac', 'layout' => '2x2', 'rows' => 10, 'last5' => true],
            ],
            'desh-travels' => [
                'hyundai_ac' => ['name' => 'Desh Travels Hyundai AC', 'reg' => 'DHA-METRO-BA-15-8101', 'type' => 'ac', 'layout' => '2x2', 'rows' => 9, 'last5' => false],
                'hino_non_ac' => ['name' => 'Desh Travels Hino Non-AC', 'reg' => 'DHA-METRO-BA-14-8201', 'type' => 'non_ac', 'layout' => '2x2', 'rows' => 10, 'last5' => true],
            ],
        ];

        $buses = [];
        foreach ($fleet as $opSlug => $items) {
            $operator = $operators[$opSlug];
            foreach ($items as $busKey => $cfg) {
                $generated = $seatGenerator->generate($cfg['layout'], $cfg['rows'], $cfg['last5']);
                $buses[$opSlug][$busKey] = Bus::updateOrCreate(
                    ['registration_number' => $cfg['reg']],
                    [
                        'operator_id' => $operator->id,
                        'name' => $cfg['name'],
                        'bus_type' => $cfg['type'],
                        'seat_layout_type' => $cfg['layout'],
                        'total_seats' => $generated['total_seats'],
                        'seat_map' => $generated['seat_map'],
                        'is_active' => true,
                    ],
                );
            }
        }

        return $buses;
    }

    private function seedRoutes(array $operators, $locations): array
    {
        $corridors = [
            ['from' => 'dhaka', 'to' => 'chattogram', 'km' => 242, 'min' => 330, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan', 'soudia-coach']],
            ['from' => 'chattogram', 'to' => 'dhaka', 'km' => 242, 'min' => 330, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan', 'soudia-coach']],

            ['from' => 'dhaka', 'to' => 'coxs-bazar', 'km' => 390, 'min' => 510, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan', 'soudia-coach']],
            ['from' => 'coxs-bazar', 'to' => 'dhaka', 'km' => 390, 'min' => 510, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan', 'soudia-coach']],

            ['from' => 'dhaka', 'to' => 'sylhet', 'km' => 240, 'min' => 300, 'ops' => ['hanif-enterprise', 'green-line-paribahan', 'ena-transport']],
            ['from' => 'sylhet', 'to' => 'dhaka', 'km' => 240, 'min' => 300, 'ops' => ['hanif-enterprise', 'green-line-paribahan', 'ena-transport']],

            ['from' => 'dhaka', 'to' => 'rajshahi', 'km' => 255, 'min' => 345, 'ops' => ['hanif-enterprise', 'desh-travels']],
            ['from' => 'rajshahi', 'to' => 'dhaka', 'km' => 255, 'min' => 345, 'ops' => ['hanif-enterprise', 'desh-travels']],

            ['from' => 'dhaka', 'to' => 'khulna', 'km' => 215, 'min' => 270, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan']],
            ['from' => 'khulna', 'to' => 'dhaka', 'km' => 215, 'min' => 270, 'ops' => ['hanif-enterprise', 'shohagh-paribahan', 'green-line-paribahan']],

            ['from' => 'dhaka', 'to' => 'rangpur', 'km' => 310, 'min' => 390, 'ops' => ['hanif-enterprise', 'ena-transport']],
            ['from' => 'rangpur', 'to' => 'dhaka', 'km' => 310, 'min' => 390, 'ops' => ['hanif-enterprise', 'ena-transport']],

            ['from' => 'dhaka', 'to' => 'barishal', 'km' => 170, 'min' => 210, 'ops' => ['hanif-enterprise', 'green-line-paribahan']],
            ['from' => 'barishal', 'to' => 'dhaka', 'km' => 170, 'min' => 210, 'ops' => ['hanif-enterprise', 'green-line-paribahan']],

            ['from' => 'dhaka', 'to' => 'mymensingh', 'km' => 120, 'min' => 165, 'ops' => ['ena-transport']],
            ['from' => 'mymensingh', 'to' => 'dhaka', 'km' => 120, 'min' => 165, 'ops' => ['ena-transport']],

            ['from' => 'chattogram', 'to' => 'coxs-bazar', 'km' => 150, 'min' => 210, 'ops' => ['soudia-coach', 'hanif-enterprise']],
            ['from' => 'coxs-bazar', 'to' => 'chattogram', 'km' => 150, 'min' => 210, 'ops' => ['soudia-coach', 'hanif-enterprise']],
        ];

        $routes = [];
        foreach ($corridors as $corridor) {
            $origin = $locations->get($corridor['from']);
            $dest = $locations->get($corridor['to']);
            if (! $origin || ! $dest) {
                continue;
            }

            foreach ($corridor['ops'] as $opSlug) {
                $operator = $operators[$opSlug];
                $route = Route::updateOrCreate(
                    [
                        'operator_id' => $operator->id,
                        'origin_location_id' => $origin->id,
                        'destination_location_id' => $dest->id,
                    ],
                    [
                        'distance_km' => $corridor['km'],
                        'estimated_duration_minutes' => $corridor['min'],
                        'is_active' => true,
                    ],
                );

                $routes[] = [
                    'route' => $route,
                    'opSlug' => $opSlug,
                    'fromSlug' => $corridor['from'],
                    'toSlug' => $corridor['to'],
                    'durationMin' => $corridor['min'],
                ];
            }
        }

        return $routes;
    }

    private function seedThreeMonthSchedules(array $routes, array $buses, array $counters): void
    {
        $scheduleTemplates = [
            'dhaka->chattogram' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '07:30', 'fare' => 680],
                ['op' => 'hanif-enterprise', 'bus' => 'hyundai_ac', 'time' => '22:30', 'fare' => 1350],
                ['op' => 'shohagh-paribahan', 'bus' => 'scania_ac', 'time' => '09:00', 'fare' => 1500],
                ['op' => 'green-line-paribahan', 'bus' => 'double_decker', 'time' => '14:30', 'fare' => 1600],
                ['op' => 'soudia-coach', 'bus' => 'mercedes_ac', 'time' => '23:15', 'fare' => 1450],
            ],
            'chattogram->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:00', 'fare' => 680],
                ['op' => 'shohagh-paribahan', 'bus' => 'scania_ac', 'time' => '15:00', 'fare' => 1500],
                ['op' => 'green-line-paribahan', 'bus' => 'double_decker', 'time' => '22:45', 'fare' => 1600],
                ['op' => 'soudia-coach', 'bus' => 'hino_non_ac', 'time' => '10:30', 'fare' => 680],
            ],
            'dhaka->coxs-bazar' => [
                ['op' => 'hanif-enterprise', 'bus' => 'volvo_sleeper', 'time' => '22:00', 'fare' => 2400],
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:30', 'fare' => 1100],
                ['op' => 'shohagh-paribahan', 'bus' => 'double_decker', 'time' => '22:30', 'fare' => 2100],
                ['op' => 'green-line-paribahan', 'bus' => 'sleeper', 'time' => '23:00', 'fare' => 2500],
                ['op' => 'soudia-coach', 'bus' => 'mercedes_ac', 'time' => '21:45', 'fare' => 1950],
            ],
            'coxs-bazar->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'volvo_sleeper', 'time' => '21:30', 'fare' => 2400],
                ['op' => 'shohagh-paribahan', 'bus' => 'double_decker', 'time' => '22:00', 'fare' => 2100],
                ['op' => 'green-line-paribahan', 'bus' => 'sleeper', 'time' => '22:30', 'fare' => 2500],
                ['op' => 'soudia-coach', 'bus' => 'hino_non_ac', 'time' => '09:00', 'fare' => 1100],
            ],
            'dhaka->sylhet' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '07:45', 'fare' => 580],
                ['op' => 'green-line-paribahan', 'bus' => 'scania_ac', 'time' => '15:15', 'fare' => 1300],
                ['op' => 'ena-transport', 'bus' => 'hyundai_ac', 'time' => '22:15', 'fare' => 1200],
                ['op' => 'ena-transport', 'bus' => 'hino_non_ac', 'time' => '11:00', 'fare' => 570],
            ],
            'sylhet->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:30', 'fare' => 580],
                ['op' => 'green-line-paribahan', 'bus' => 'scania_ac', 'time' => '16:00', 'fare' => 1300],
                ['op' => 'ena-transport', 'bus' => 'hyundai_ac', 'time' => '22:30', 'fare' => 1200],
            ],
            'dhaka->rajshahi' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '07:30', 'fare' => 650],
                ['op' => 'desh-travels', 'bus' => 'hyundai_ac', 'time' => '14:00', 'fare' => 1300],
                ['op' => 'desh-travels', 'bus' => 'hino_non_ac', 'time' => '22:30', 'fare' => 650],
            ],
            'rajshahi->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:00', 'fare' => 650],
                ['op' => 'desh-travels', 'bus' => 'hyundai_ac', 'time' => '15:00', 'fare' => 1300],
            ],
            'dhaka->khulna' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '07:00', 'fare' => 700],
                ['op' => 'shohagh-paribahan', 'bus' => 'scania_ac', 'time' => '14:30', 'fare' => 1400],
                ['op' => 'green-line-paribahan', 'bus' => 'scania_ac', 'time' => '22:00', 'fare' => 1450],
            ],
            'khulna->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:00', 'fare' => 700],
                ['op' => 'shohagh-paribahan', 'bus' => 'scania_ac', 'time' => '15:30', 'fare' => 1400],
            ],
            'dhaka->rangpur' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:15', 'fare' => 750],
                ['op' => 'hanif-enterprise', 'bus' => 'hyundai_ac', 'time' => '22:15', 'fare' => 1450],
                ['op' => 'ena-transport', 'bus' => 'hino_non_ac', 'time' => '23:00', 'fare' => 750],
            ],
            'rangpur->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '09:00', 'fare' => 750],
                ['op' => 'ena-transport', 'bus' => 'hyundai_ac', 'time' => '22:00', 'fare' => 1400],
            ],
            'dhaka->barishal' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '07:30', 'fare' => 550],
                ['op' => 'green-line-paribahan', 'bus' => 'scania_ac', 'time' => '15:00', 'fare' => 1100],
            ],
            'barishal->dhaka' => [
                ['op' => 'hanif-enterprise', 'bus' => 'hino_non_ac', 'time' => '08:30', 'fare' => 550],
                ['op' => 'green-line-paribahan', 'bus' => 'scania_ac', 'time' => '16:00', 'fare' => 1100],
            ],
            'dhaka->mymensingh' => [
                ['op' => 'ena-transport', 'bus' => 'hino_non_ac', 'time' => '08:00', 'fare' => 350],
                ['op' => 'ena-transport', 'bus' => 'hyundai_ac', 'time' => '16:30', 'fare' => 550],
            ],
            'mymensingh->dhaka' => [
                ['op' => 'ena-transport', 'bus' => 'hino_non_ac', 'time' => '09:30', 'fare' => 350],
                ['op' => 'ena-transport', 'bus' => 'hyundai_ac', 'time' => '18:00', 'fare' => 550],
            ],
            'chattogram->coxs-bazar' => [
                ['op' => 'soudia-coach', 'bus' => 'hino_non_ac', 'time' => '08:30', 'fare' => 450],
                ['op' => 'hanif-enterprise', 'bus' => 'hyundai_ac', 'time' => '14:30', 'fare' => 750],
            ],
            'coxs-bazar->chattogram' => [
                ['op' => 'soudia-coach', 'bus' => 'hino_non_ac', 'time' => '09:00', 'fare' => 450],
                ['op' => 'hanif-enterprise', 'bus' => 'hyundai_ac', 'time' => '16:00', 'fare' => 750],
            ],
        ];

        $today = Carbon::today();
        $endDate = $today->copy()->addDays(self::SCHEDULE_DAYS);

        $existingKeys = Trip::query()
            ->where('departure_at', '>=', $today->toDateTimeString())
            ->where('departure_at', '<=', $endDate->toDateTimeString())
            ->get(['route_id', 'bus_id', 'departure_at'])
            ->mapWithKeys(fn (Trip $t) => [
                "{$t->route_id}|{$t->bus_id}|{$t->departure_at->format('Y-m-d H:i')}" => true,
            ])
            ->all();

        $routeIndex = [];
        foreach ($routes as $item) {
            $routeIndex["{$item['fromSlug']}->{$item['toSlug']}"][$item['opSlug']] = $item;
        }

        $now = now();
        $stopsBuffer = [];
        $seatsBuffer = [];

        DB::transaction(function () use ($scheduleTemplates, $routeIndex, $buses, $counters, $today, $existingKeys, $now, &$stopsBuffer, &$seatsBuffer) {
            for ($day = 0; $day < self::SCHEDULE_DAYS; $day++) {
                $date = $today->copy()->addDays($day);

                foreach ($scheduleTemplates as $corridorKey => $slots) {
                    foreach ($slots as $slot) {
                        $routeInfo = $routeIndex[$corridorKey][$slot['op']] ?? null;
                        $bus = $buses[$slot['op']][$slot['bus']] ?? null;
                        if (! $routeInfo || ! $bus) {
                            continue;
                        }

                        $departure = $date->copy()->setTimeFromTimeString($slot['time']);
                        $lookupKey = "{$routeInfo['route']->id}|{$bus->id}|{$departure->format('Y-m-d H:i')}";
                        if (isset($existingKeys[$lookupKey])) {
                            continue;
                        }

                        $arrival = $departure->copy()->addMinutes($routeInfo['durationMin']);

                        $trip = Trip::create([
                            'operator_id' => $routeInfo['route']->operator_id,
                            'route_id' => $routeInfo['route']->id,
                            'bus_id' => $bus->id,
                            'departure_at' => $departure,
                            'arrival_at' => $arrival,
                            'base_fare' => $slot['fare'],
                            'status' => 'scheduled',
                        ]);

                        $boardingList = $counters[$slot['op']][$routeInfo['fromSlug']] ?? [];
                        $droppingList = $counters[$slot['op']][$routeInfo['toSlug']] ?? [];

                        $sortOrder = 0;
                        foreach (array_slice($boardingList, 0, 2) as $idx => $counter) {
                            $stopsBuffer[] = [
                                'trip_id' => $trip->id,
                                'counter_id' => $counter->id,
                                'type' => 'boarding',
                                'stop_time' => $departure->copy()->addMinutes($idx * 20),
                                'sort_order' => $sortOrder++,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        foreach (array_slice($droppingList, 0, 2) as $idx => $counter) {
                            $stopsBuffer[] = [
                                'trip_id' => $trip->id,
                                'counter_id' => $counter->id,
                                'type' => 'dropping',
                                'stop_time' => $arrival->copy()->addMinutes($idx * 15),
                                'sort_order' => $sortOrder++,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        foreach ($bus->seat_map['rows'] ?? [] as $row) {
                            foreach ($row['seats'] ?? [] as $seatNumber) {
                                if ($seatNumber === null) {
                                    continue;
                                }

                                $seatsBuffer[] = [
                                    'trip_id' => $trip->id,
                                    'seat_number' => $seatNumber,
                                    'fare' => $slot['fare'],
                                    'status' => 'available',
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                            }
                        }

                        if (count($stopsBuffer) >= 1000) {
                            TripStop::insert($stopsBuffer);
                            $stopsBuffer = [];
                        }

                        if (count($seatsBuffer) >= 2000) {
                            TripSeat::insert($seatsBuffer);
                            $seatsBuffer = [];
                        }
                    }
                }
            }

            if ($stopsBuffer !== []) {
                TripStop::insert($stopsBuffer);
            }

            if ($seatsBuffer !== []) {
                TripSeat::insert($seatsBuffer);
            }
        });
    }
}
