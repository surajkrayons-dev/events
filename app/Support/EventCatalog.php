<?php

namespace App\Support;

class EventCatalog
{
    public const GROUPS = [
        'Corporate & internal' => [
            'conference' => 'Conference', 'summit' => 'Summit', 'town-hall' => 'Town hall',
            'employee-meet' => 'Employee meet', 'onboarding' => 'Employee onboarding', 'team-building' => 'Team building',
            'sales-kickoff' => 'Sales kickoff', 'product-launch' => 'Product launch', 'client-meeting' => 'Client meeting',
            'awards' => 'Awards ceremony', 'offsite' => 'Company offsite',
        ],
        'Industry & technology' => [
            'trade-show' => 'Trade show', 'expo' => 'Exhibition / expo', 'convention' => 'Convention',
            'networking' => 'Networking meetup', 'webinar' => 'Webinar', 'hackathon' => 'Hackathon',
            'startup-pitch' => 'Startup pitch', 'panel' => 'Panel discussion', 'roadshow' => 'Roadshow',
        ],
        'Education & campus' => [
            'student-event' => 'Student event', 'school-function' => 'School function', 'college-fest' => 'College fest',
            'workshop' => 'Workshop', 'training' => 'Training program', 'seminar' => 'Seminar',
            'career-fair' => 'Career fair', 'orientation' => 'Campus orientation', 'graduation' => 'Graduation',
            'reunion' => 'Alumni reunion', 'academic-competition' => 'Academic competition',
        ],
        'Community & public' => [
            'fundraiser' => 'Fundraiser', 'volunteer' => 'Volunteer drive', 'public-forum' => 'Public forum',
            'government' => 'Government event', 'religious' => 'Religious gathering', 'cultural-festival' => 'Cultural festival',
            'community-meet' => 'Community meetup', 'family-day' => 'Family day', 'holiday' => 'Holiday celebration',
        ],
        'Arts & entertainment' => [
            'concert' => 'Concert', 'music-festival' => 'Music festival', 'theatre' => 'Theatre performance',
            'comedy' => 'Comedy show', 'film-screening' => 'Film screening', 'art-show' => 'Art show',
            'fashion' => 'Fashion show', 'book-event' => 'Book event', 'fan-meet' => 'Fan meetup',
        ],
        'Sports & outdoor' => [
            'marathon' => 'Marathon / race', 'tournament' => 'Sports tournament', 'league' => 'League match',
            'fitness' => 'Fitness class', 'cycling' => 'Cycling event', 'trek' => 'Hike / trek',
            'tour' => 'Guided tour', 'esports' => 'Esports tournament', 'auto-show' => 'Auto / boat / air show',
        ],
        'Wellness, food & lifestyle' => [
            'health-camp' => 'Health camp', 'blood-drive' => 'Blood donation drive', 'wellness' => 'Wellness retreat',
            'yoga' => 'Yoga session', 'food-festival' => 'Food festival', 'tasting' => 'Tasting event',
            'market' => 'Market / pop-up', 'hobby-club' => 'Hobby club', 'open-house' => 'Open house',
        ],
        'Hospitality & social' => [
            'gala' => 'Gala dinner', 'wedding' => 'Wedding', 'reception' => 'Reception', 'banquet' => 'Banquet',
            'party' => 'Private party', 'birthday' => 'Birthday', 'anniversary' => 'Anniversary', 'vip' => 'VIP / hospitality event',
        ],
        'Custom' => ['other' => 'Other / custom event'],
    ];

    public const FORMATS = ['in_person' => 'In person', 'virtual' => 'Virtual', 'hybrid' => 'Hybrid'];

    private const FIELD_TYPES = [
        'text' => 'Short text', 'textarea' => 'Long text', 'email' => 'Email',
        'tel' => 'Phone', 'number' => 'Number', 'date' => 'Date',
        'select' => 'Dropdown', 'radio' => 'Single choice', 'checkboxes' => 'Multiple choice',
        'consent' => 'Consent checkbox',
    ];

    public static function types(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    public static function fieldTypes(): array
    {
        return self::FIELD_TYPES;
    }

    public static function suggestions(): array
    {
        $recommended = [];
        foreach (self::GROUPS as $group => $types) {
            foreach ($types as $type => $label) {
                $recommended[$type] = [
                    ['label' => 'Email address', 'type' => 'email', 'required' => true],
                    ...self::fieldsFor($type, $group),
                ];
            }
        }

        return $recommended;
    }

    private static function fieldsFor(string $type, string $group): array
    {
        $fields = match (true) {
            in_array($type, ['expo', 'trade-show', 'convention', 'market'], true) => [
                ['Organization', 'text', true], ['Job title'], ['Booth or exhibitor name'],
                ['Attendee role', 'select', true, ['Visitor', 'Exhibitor', 'Sponsor', 'Speaker', 'Press']],
            ],
            in_array($type, ['hackathon', 'esports', 'tournament', 'academic-competition'], true) => [
                ['Team name', 'text', true], ['Category or division'], ['Role on the team'],
            ],
            $type === 'marathon' || $type === 'cycling' => [
                ['Distance', 'select', true, ['5 km', '10 km', '21 km', 'Other']],
                ['T-shirt size', 'select', false, ['XS', 'S', 'M', 'L', 'XL', 'XXL']],
                ['Emergency contact number', 'tel'],
            ],
            in_array($type, ['volunteer', 'fundraiser', 'blood-drive'], true) => [
                ['Phone number', 'tel'], ['Preferred time slot'], ['How would you like to participate?', 'textarea'],
            ],
            in_array($type, ['workshop', 'training', 'seminar', 'webinar'], true) => [
                ['Organization or institution'], ['Experience level', 'select', false, ['Beginner', 'Intermediate', 'Advanced']],
                ['What would you like to learn?', 'textarea'],
            ],
            in_array($type, ['conference', 'summit', 'networking', 'panel'], true) => [
                ['Organization', 'text', true], ['Job title'], ['Sessions or topics of interest', 'textarea'],
            ],
            $group === 'Corporate & internal' => [
                ['Employee ID', 'text', true], ['Department', 'text', true], ['Job title'],
            ],
            $group === 'Education & campus' => [
                ['Institution', 'text', true], ['Student ID'], ['Course or class'], ['Year / semester'],
            ],
            $group === 'Sports & outdoor' => [
                ['Phone number', 'tel'], ['Experience level'], ['Emergency contact number', 'tel'],
            ],
            $group === 'Hospitality & social' || $type === 'food-festival' || $type === 'tasting' => [
                ['Accompanying guests', 'number'], ['Meal preference', 'select', false, ['Vegetarian', 'Non-vegetarian', 'Vegan', 'No preference']],
                ['Dietary requirements', 'textarea'],
            ],
            default => [['Phone number', 'tel']],
        };

        return array_map(fn (array $field) => [
            'label' => $field[0], 'type' => $field[1] ?? 'text', 'required' => $field[2] ?? false,
            'options' => implode("\n", $field[3] ?? []),
        ], $fields);
    }
}
