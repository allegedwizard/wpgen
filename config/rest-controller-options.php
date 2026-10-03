<?php
return [
    [
        'key'         => 'controller_class',
        'label'       => 'Controller Class Name',
        'description' => 'Class name prefix for the REST controller, ie: Badges creates BadgesRestController',
        'type'        => 'string',
    ],
    [
        'key'         => 'route_base',
        'label'       => 'Route Base',
        'description' => 'Route base under the plugin REST namespace, without slashes, ie: badges creates /wp-json/{text-domain}/v1/badges',
        'type'        => 'string',
    ],
];
