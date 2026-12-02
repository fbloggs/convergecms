<?php

return [

    /*
    | Public website name, shown in the header, footer, page titles and Open Graph tags.
    | Separate from APP_NAME, which names the CMS itself (admin panel, emails).
    */

    'name' => env('SITE_NAME', env('APP_NAME', 'Laravel')),

    /*
    | Where contact-form messages are emailed (comma-separated). When empty, Site Admins
    | are notified, or every CMS user if there are none. Messages are always saved and
    | listed under Messages in the admin, whatever happens to the email.
    */

    'contact_email' => env('CONTACT_EMAIL'),

];
