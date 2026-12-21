<?php

return [
    // Starting value for the extra wishes added to the public counter.
    // Admins change it under Admin → Settings, which takes priority over this.
    'count_offset' => (int) env('WISH_COUNT_OFFSET', 0),

    // Number of shade cards on the public Wish Tree (11 rows = 66 cards).
    'tree_size' => 66,

    // Must match SHADES in the front end (same order). Shown in the admin panel.
    'shades' => [
        ['name' => 'Auspicious Red', 'code' => 'X202', 'hex' => '#C04756'],
        ['name' => 'Jolly Holly',    'code' => '7653', 'hex' => '#519E40'],
        ['name' => 'Victorian Gold', 'code' => 'X103', 'hex' => '#EEB81B'],
        ['name' => 'Winged Angel',   'code' => '8100', 'hex' => '#F7EDE9'],
        ['name' => 'Pink Candy',     'code' => '8063', 'hex' => '#F29495'],
        ['name' => 'Silent Night',   'code' => '8254', 'hex' => '#5D646A'],
        ['name' => 'Ginger Bread',   'code' => '8599', 'hex' => '#B2856D'],
        ['name' => 'Morning Frost',  'code' => '7361', 'hex' => '#82C5DD'],
        ['name' => 'Plum Pudding',   'code' => 'K291', 'hex' => '#70525B'],
        ['name' => 'Festivity',      'code' => '7774', 'hex' => '#D9CF4C'],
        ['name' => 'Sleigh Bells',   'code' => '8295', 'hex' => '#868685'],
        ['name' => 'Pine Lake',      'code' => '9755', 'hex' => '#2F805B'],
    ],

    'lead_statuses' => ['new' => 'New', 'contacted' => 'Contacted', 'converted' => 'Converted', 'not_interested' => 'Not interested'],
    // All lead types (labels used in the admin). 'wish_sender' = phone/email given before painting a wish.
    'lead_interests' => ['wish_sender' => 'Painted a wish', 'site_visit' => 'Free site visit', 'quote' => 'Painting quotation'],
    // Options offered on the "Book a free site visit" form.
    'lead_form_interests' => ['site_visit', 'quote'],

    // Shown next to the consent checkbox; stored with every lead so you can prove what was agreed.
    'consent_text' => 'I agree that Asian Paints Causeway may contact me by phone, SMS or WhatsApp about this enquiry and offers.',
];
