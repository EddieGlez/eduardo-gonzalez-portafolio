<?php

declare(strict_types=1);

return [
    'app_name' => 'U.S. Naturalization Practice Test',
    'state_name' => 'Illinois',
    'state_abbreviation' => 'IL',
    'state_capital' => 'Springfield',

    // Optional: add a five-digit ZIP code to let the app try to find the
    // current U.S. representative from the official House website.
    // ZIP codes that cross more than one district may still require the
    // representative's name to be entered on the start page.
    'default_zip_code' => '',

    // Official pages are checked at most once every 24 hours.
    'cache_hours' => 24,

    // Verified fallback answers used if the hosting server cannot reach
    // the official websites. Review these before publishing the project.
    'fallback_answers' => [
        'president' => ['Donald J. Trump', 'Donald Trump', 'Trump'],
        'vice_president' => ['JD Vance', 'J.D. Vance', 'Vance'],
        'speaker' => ['Mike Johnson', 'Johnson'],
        'chief_justice' => ['John G. Roberts, Jr.', 'John Roberts', 'Roberts'],
        'senators' => [
            'Richard J. Durbin',
            'Dick Durbin',
            'Durbin',
            'Tammy Duckworth',
            'Duckworth',
        ],
        'representative' => [],
        'governor' => ['JB Pritzker', 'J.B. Pritzker', 'Pritzker'],
        'state_capital' => ['Springfield'],
    ],

    'official_sources' => [
        'white_house' => 'https://www.whitehouse.gov/administration/',
        'house_leadership' => 'https://www.house.gov/leadership',
        'supreme_court' => 'https://www.supremecourt.gov/about/about.aspx',
        'state_senators' => 'https://www.senate.gov/states/IL/intro.htm',
        'state_governor' => 'https://governorsmansion.illinois.gov/',
        'representative_lookup' => 'https://www.house.gov/htbin/findrep?ZIP=',
        'uscis_updates' => 'https://www.uscis.gov/citizenship/testupdates',
    ],
];
