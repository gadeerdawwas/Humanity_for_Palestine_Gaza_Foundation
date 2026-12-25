<?php

/*
| Tables the API exposes, with their columns and types.
| Types: string, text, int, float, bool, date, datetime.
| read:   'public' = anyone can read, 'admin' = only logged-in admins.
| insert: 'public' = anyone can add rows (contact form, newsletter), 'admin' otherwise.
| Update and delete are always admin only.
*/

return [

    'projects' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'title_ar' => 'string',
            'title_en' => 'string',
            'short_description_ar' => 'text',
            'short_description_en' => 'text',
            'description_ar' => 'text',
            'description_en' => 'text',
            'category' => 'string',
            'status' => 'string',
            'cover_image_url' => 'text',
            'location_ar' => 'string',
            'location_en' => 'string',
            'funding_goal' => 'float',
            'amount_raised' => 'float',
            'currency' => 'string',
            'expected_beneficiaries' => 'int',
            'donation_url' => 'text',
            'donation_enabled' => 'bool',
            'start_date' => 'date',
            'target_date' => 'date',
            'featured' => 'bool',
            'display_order' => 'int',
            'created_at' => 'datetime',
        ],
    ],

    'initiatives' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'title_ar' => 'string',
            'title_en' => 'string',
            'description_ar' => 'text',
            'description_en' => 'text',
            'cover_image_url' => 'text',
            'category' => 'string',
            'status' => 'string',
            'beneficiaries' => 'int',
            'implementation_date' => 'date',
            'location_ar' => 'string',
            'location_en' => 'string',
            'display_order' => 'int',
            'featured' => 'bool',
            'created_at' => 'datetime',
        ],
    ],

    'initiative_images' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'initiative_id' => 'string',
            'image_url' => 'text',
            'caption_ar' => 'text',
            'caption_en' => 'text',
            'display_order' => 'int',
            'created_at' => 'datetime',
        ],
    ],

    'initiative_videos' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'initiative_id' => 'string',
            'video_url' => 'text',
            'video_type' => 'string',
            'title_ar' => 'string',
            'title_en' => 'string',
            'description_ar' => 'text',
            'description_en' => 'text',
            'thumbnail_url' => 'text',
            'display_order' => 'int',
            'created_at' => 'datetime',
        ],
    ],

    'gallery_images' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'image_url' => 'text',
            'caption_ar' => 'text',
            'caption_en' => 'text',
            'display_order' => 'int',
            'created_at' => 'datetime',
        ],
    ],

    'services' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'number' => 'int',
            'title_ar' => 'string',
            'title_en' => 'string',
            'description_ar' => 'text',
            'description_en' => 'text',
            'accent_color' => 'string',
            'icon_name' => 'string',
            'category_slug' => 'string',
            'display_order' => 'int',
            'created_at' => 'datetime',
        ],
    ],

    'partners' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'type' => 'string',
            'name_ar' => 'string',
            'name_en' => 'string',
            'role_ar' => 'string',
            'role_en' => 'string',
            'image_url' => 'text',
            'website_url' => 'text',
            'display_order' => 'int',
            'enabled' => 'bool',
            'created_at' => 'datetime',
        ],
    ],

    'impact_stats' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'label_ar' => 'string',
            'label_en' => 'string',
            'value' => 'int',
            'suffix' => 'string',
            'display_order' => 'int',
            'enabled' => 'bool',
            'created_at' => 'datetime',
        ],
    ],

    'site_settings' => [
        'read' => 'public',
        'insert' => 'admin',
        'columns' => [
            'id' => 'string',
            'key' => 'string',
            'value' => 'text',
            'created_at' => 'datetime',
        ],
    ],

    'contact_messages' => [
        'read' => 'admin',
        'insert' => 'public',
        // Columns anyone may fill when adding a row; everything else is ignored.
        'public_insert_columns' => ['name', 'email', 'phone', 'message'],
        'columns' => [
            'id' => 'string',
            'name' => 'string',
            'email' => 'string',
            'phone' => 'string',
            'message' => 'text',
            'status' => 'string',
            'created_at' => 'datetime',
        ],
    ],

    'newsletter_subscribers' => [
        'read' => 'admin',
        'insert' => 'public',
        'public_insert_columns' => ['email'],
        'columns' => [
            'id' => 'string',
            'email' => 'string',
            'created_at' => 'datetime',
        ],
    ],

    'admin_users' => [
        // The login page checks this table; a logged-in admin can read it.
        'read' => 'admin',
        'insert' => 'admin',
        'writable' => false, // never changed through the API; use php artisan admin:create
        'columns' => [
            'id' => 'string',
            'user_id' => 'string',
            'created_at' => 'datetime',
        ],
    ],
];
