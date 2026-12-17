@php
    // Google reads this to understand the shop as a local business ("laptop shop in Karachi",
    // "Zass Computer", map results). Name, address and phone must match the Google Business Profile.
    [$lat, $lng] = array_map('floatval', array_pad(explode(',', (string) ($settings['map_pin'] ?? '')), 2, 0));
    $days = array_values(array_diff(
        ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        [$settings['closed_on'] ?? '']
    ));
    $phone = '+'.preg_replace('/\D/', '', $settings['phone']);
    $sameAs = array_values(array_filter([$settings['facebook'], $settings['instagram'], $settings['tiktok'], $settings['youtube']]));
    $names = ['Zass', 'Zass Computer', 'Zass Computers', 'Zass Laptops', 'Zass Computers and Laptops'];

    $business = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'ComputerStore',
        '@id' => url('/').'#store',
        'name' => $settings['store_name'],
        'alternateName' => $names,
        'description' => 'Laptop shop in Techno City Mall, Saddar, Karachi. New and used laptops, MacBooks, gaming laptops and laptop parts (RAM, SSDs, batteries, chargers, screens) with warranty. Cash on delivery all over Pakistan.',
        'url' => url('/'),
        'logo' => asset('img/logo-icon.svg'),
        'image' => asset('img/logo.svg'),
        'telephone' => $phone,
        'email' => $settings['email'] ?: null,
        'priceRange' => 'Rs',
        'currenciesAccepted' => 'PKR',
        'paymentAccepted' => 'Cash, Bank transfer',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $settings['address'],
            'addressLocality' => 'Karachi',
            'addressRegion' => 'Sindh',
            'postalCode' => '74000',
            'addressCountry' => 'PK',
        ],
        'geo' => ($lat && $lng) ? ['@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng] : null,
        'hasMap' => $settings['map_url'] ?: null,
        'openingHoursSpecification' => [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => $days,
            'opens' => ($settings['opens'] ?? null) ?: '11:00',
            'closes' => ($settings['closes'] ?? null) ?: '21:00',
        ]],
        'areaServed' => [
            ['@type' => 'City', 'name' => 'Karachi'],
            ['@type' => 'Country', 'name' => 'Pakistan'],
        ],
        'sameAs' => $sameAs ?: null,
    ]);

    $website = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => url('/').'#website',
        'name' => $settings['store_name'],
        'alternateName' => $names,
        'url' => url('/'),
        'publisher' => ['@id' => url('/').'#store'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('shop').'?q={search_term_string}'],
            'query-input' => 'required name=search_term_string',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode([$business, $website], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@isset($faq)
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($qa) => [
        '@type' => 'Question',
        'name' => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
    ], $faq),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endisset
