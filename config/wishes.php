<?php

return [
    // Starting value for the extra wishes added to the public counter.
    // Admins change it under Admin → Settings, which takes priority over this.
    'count_offset' => (int) env('WISH_COUNT_OFFSET', 0),

    // Comma-separated IP addresses or CIDR ranges allowed to access /admin (empty = allow all).
    'admin_allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))))),

    // Number of shade cards on the public Wish Tree (11 rows = 66 cards).
    'tree_size' => 66,

    // The full Asian Paints Causeway colour catalogue (resources/app/shades.json, also
    // embedded in the app). Keyed by shade code: ['code','name','hex','family'].
    'shades' => (function () {
        $data = json_decode(file_get_contents(resource_path('app/shades.json')), true);
        $out = [];
        foreach ($data['shades'] as [$code, $name, $hex, $fam]) {
            $out[$code] = ['code' => $code, 'name' => $name, 'hex' => $hex, 'family' => $data['families'][$fam]];
        }

        return $out;
    })(),

    // Old wishes stored a position in the first 12-shade list; these are the codes for those positions.
    'legacy_shades' => json_decode(file_get_contents(resource_path('app/shades.json')), true)['legacy'],

    'lead_statuses' => ['new' => 'New', 'contacted' => 'Contacted', 'converted' => 'Converted', 'not_interested' => 'Not interested'],
    // All lead types (labels used in the admin). 'wish_sender' = phone/email given before painting a wish.
    'lead_interests' => ['wish_sender' => 'Painted a wish', 'site_visit' => 'Free site visit', 'quote' => 'Painting quotation'],
    // Options offered on the "Book a free site visit" form.
    'lead_form_interests' => ['site_visit', 'quote'],

    // Shown next to the consent checkbox; stored with every lead so you can prove what was agreed.
    'consent_text' => 'I agree that Asian Paints Causeway may contact me by phone, SMS or WhatsApp about this enquiry and offers.',
];
