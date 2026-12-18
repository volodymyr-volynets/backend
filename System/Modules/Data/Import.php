<?php

/*
 * This file is part of Numbers Framework.
 *
 * (c) Volodymyr Volynets <volodymyr.volynets@gmail.com>
 *
 * This source file is subject to the Apache 2.0 license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Numbers\Backend\System\Modules\Data;

class Import extends \Object\Import
{
    public $data = [
        'modules' => [
            'options' => [
                'pk' => ['sm_module_code'],
                'model' => '\Numbers\Backend\System\Modules\Model\Collection\Modules',
                'method' => 'save'
            ],
            'data' => [
                [
                    'sm_module_code' => 'SM',
                    'sm_module_type' => 20,
                    'sm_module_name' => 'S/M System',
                    'sm_module_abbreviation' => 'S/M',
                    'sm_module_icon' => 'fa-solid fa-wrench',
                    'sm_module_transactions' => 0,
                    'sm_module_multiple' => 0,
                    'sm_module_inactive' => 0
                ],
                [
                    'sm_module_code' => 'AN',
                    'sm_module_type' => 20,
                    'sm_module_name' => 'A/N Application',
                    'sm_module_abbreviation' => 'A/N',
                    'sm_module_icon' => 'fa-brands fa-amilia',
                    'sm_module_transactions' => 0,
                    'sm_module_multiple' => 0,
                    'sm_module_inactive' => 0
                ]
            ]
        ],
        'resource_actions' => [
            'options' => [
                'pk' => ['sm_action_id'],
                'model' => '\Numbers\Backend\System\Modules\Model\Resource\Actions',
                'method' => 'save'
            ],
            'data' => [
                // all items
                [
                    'sm_action_id' => -1,
                    'sm_action_code' => 'All_Actions',
                    'sm_action_name' => 'All Actions',
                    'sm_action_icon' => 'fa-solid fa-cubes',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                // list related items
                [
                    'sm_action_id' => 1000,
                    'sm_action_code' => 'List_View',
                    'sm_action_name' => 'View List',
                    'sm_action_icon' => 'fa-solid fa-list',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 1010,
                    'sm_action_code' => 'List_Export',
                    'sm_action_name' => 'Export/Print List',
                    'sm_action_icon' => 'fa-solid fa-print',
                    'sm_action_parent_action_id' => 1000,
                    'sm_action_inactive' => 0
                ],
                // record related items
                [
                    'sm_action_id' => 2000,
                    'sm_action_code' => 'Record_View',
                    'sm_action_name' => 'View Record',
                    'sm_action_icon' => 'fa-solid fa-eye',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2001,
                    'sm_action_code' => 'Record_Public',
                    'sm_action_name' => 'View Public',
                    'sm_action_icon' => 'fa-solid fa-users-cog',
                    'sm_action_parent_action_id' => 2000,
                    'sm_action_prohibitive' => 1,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2010,
                    'sm_action_code' => 'Record_New',
                    'sm_action_name' => 'New Record',
                    'sm_action_icon' => 'fa-regular fa-file',
                    'sm_action_parent_action_id' => 2000,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2020,
                    'sm_action_code' => 'Record_Edit',
                    'sm_action_name' => 'Edit Record',
                    'sm_action_icon' => 'fa-solid fa-pen-square',
                    'sm_action_parent_action_id' => 2000,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2030,
                    'sm_action_code' => 'Record_Inactivate',
                    'sm_action_name' => 'Inactivate Record',
                    'sm_action_icon' => 'fa-solid fa-info',
                    'sm_action_parent_action_id' => 2020,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2040,
                    'sm_action_code' => 'Record_Delete',
                    'sm_action_name' => 'Delete Record',
                    'sm_action_icon' => 'fa-regular fa-trash-alt',
                    'sm_action_parent_action_id' => 2020,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2050,
                    'sm_action_code' => 'Record_Post',
                    'sm_action_name' => 'Post Record',
                    'sm_action_icon' => 'fa-solid fa-archive',
                    'sm_action_parent_action_id' => 2020,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2060,
                    'sm_action_code' => 'Record_Approve',
                    'sm_action_name' => 'Approve Record',
                    'sm_action_icon' => 'fa-regular fa-handshake',
                    'sm_action_parent_action_id' => 2020,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 2070,
                    'sm_action_code' => 'Record_Join',
                    'sm_action_name' => 'Join Record',
                    'sm_action_icon' => 'fa-regular fa-handshake',
                    'sm_action_parent_action_id' => 2000,
                    'sm_action_inactive' => 0
                ],
                // other
                [
                    'sm_action_id' => 2999,
                    'sm_action_code' => 'Other',
                    'sm_action_name' => 'Other',
                    'sm_action_icon' => 'fa-regular fa-file-image',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                // import related items
                [
                    'sm_action_id' => 3000,
                    'sm_action_code' => 'Import_Records',
                    'sm_action_name' => 'Import Records',
                    'sm_action_icon' => 'fa-solid fa-upload',
                    'sm_action_parent_action_id' => 2999,
                    'sm_action_inactive' => 0
                ],
                // report related items
                [
                    'sm_action_id' => 4000,
                    'sm_action_code' => 'Report_View',
                    'sm_action_name' => 'View Report',
                    'sm_action_icon' => 'fa-solid fa-table',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                // activate
                [
                    'sm_action_id' => 5000,
                    'sm_action_code' => 'Activate_Data',
                    'sm_action_name' => 'Activate Data',
                    'sm_action_icon' => 'fa-solid fa-link',
                    'sm_action_parent_action_id' => 2999,
                    'sm_action_inactive' => 0
                ],
            ]
        ],
        'resource_action_flags' => [
            'options' => [
                'pk' => ['sm_action_id'],
                'model' => '\Numbers\Backend\System\Modules\Model\Resource\Actions',
                'method' => 'save'
            ],
            'data' => [
                [
                    'sm_action_id' => 24999,
                    'sm_action_code' => 'Filter_Assignment',
                    'sm_action_name' => 'Filter / Assignment',
                    'sm_action_icon' => 'fa-regular fa-user-circle',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25000,
                    'sm_action_code' => 'Filter_Hide',
                    'sm_action_name' => 'Hide Filter',
                    'sm_action_icon' => 'fa-regular fa-eye-slash',
                    'sm_action_parent_action_id' => 24999,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25001,
                    'sm_action_code' => 'Filter_Self',
                    'sm_action_name' => 'Self Filter',
                    'sm_action_icon' => 'fa-regular fa-user',
                    'sm_action_parent_action_id' => 24999,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25002,
                    'sm_action_code' => 'Assignment_Self',
                    'sm_action_name' => 'Enforce User Assignment',
                    'sm_action_icon' => 'fa-regular fa-user',
                    'sm_action_parent_action_id' => 24999,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25003,
                    'sm_action_code' => 'Filter_PresetSelf',
                    'sm_action_name' => 'Preset Self Filter',
                    'sm_action_icon' => 'fa-regular fa-user',
                    'sm_action_parent_action_id' => 24999,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25004,
                    'sm_action_code' => 'Assignment_Self_Skip',
                    'sm_action_name' => 'Skip User Assignment',
                    'sm_action_icon' => 'far fa-user',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
                [
                    'sm_action_id' => 25004,
                    'sm_action_code' => 'Assignment_Self_Skip',
                    'sm_action_name' => 'Skip User Assignment',
                    'sm_action_icon' => 'far fa-user',
                    'sm_action_parent_action_id' => null,
                    'sm_action_inactive' => 0
                ],
            ]
        ],
        'resource_methods' => [
            'options' => [
                'pk' => ['sm_method_code'],
                'model' => '\Numbers\Backend\System\Modules\Model\Resource\Methods',
                'method' => 'save'
            ],
            'data' => [
                [
                    'sm_method_code' => 'Index',
                    'sm_method_name' => 'Index / List'
                ],
                [
                    'sm_method_code' => 'Edit',
                    'sm_method_name' => 'Edit / Form'
                ],
                [
                    'sm_method_code' => 'HTMLEditor',
                    'sm_method_name' => 'HTML Editor'
                ],
                [
                    'sm_method_code' => 'Preview',
                    'sm_method_name' => 'Preview'
                ],
                [
                    'sm_method_code' => 'Chat',
                    'sm_method_name' => 'Chat / Form'
                ],
                [
                    'sm_method_code' => 'Import',
                    'sm_method_name' => 'Import / Form'
                ],
                [
                    'sm_method_code' => 'AllActions',
                    'sm_method_name' => 'All Actions'
                ],
                [
                    'sm_method_code' => 'TreeView',
                    'sm_method_name' => 'Tree View / Form'
                ],
                [
                    'sm_method_code' => 'Activate',
                    'sm_method_name' => 'Other / Activate'
                ],
            ]
        ],
        'features' => [
            'options' => [
                'pk' => ['sm_feature_code'],
                'model' => '\Numbers\Backend\System\Modules\Model\Collection\Module\Features',
                'method' => 'save'
            ],
            'data' => [
                [
                    'sm_feature_module_code' => 'SM',
                    'sm_feature_code' => 'SM::OPEN_RECORD_IN_NEW_TAB',
                    'sm_feature_type' => 40,
                    'sm_feature_name' => 'S/M Open Record In New Tab',
                    'sm_feature_icon' => 'fa-solid fa-pen-square',
                    'sm_feature_activation_model' => null,
                    'sm_feature_activated_by_default' => 1,
                    'sm_feature_inactive' => 0,
                    'sm_feature_prohibitive' => 1,
                    '\Numbers\Backend\System\Modules\Model\Module\Dependencies' => []
                ],
            ]
        ],
        'clearance_levels' => [
            'options' => [
                'pk' => ['sm_secclearlevel_id'],
                'model' => '\Numbers\Backend\System\Modules\Model\Security\ClearanceLevels',
                'method' => 'save'
            ],
            'data' => [
                [
                    'sm_secclearlevel_id' => 0,
                    'sm_secclearlevel_code' => 'PUBLIC',
                    'sm_secclearlevel_name' => 'Public',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
                [
                    'sm_secclearlevel_id' => 10,
                    'sm_secclearlevel_code' => 'INTERNAL',
                    'sm_secclearlevel_name' => 'Internal',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
                [
                    'sm_secclearlevel_id' => 20,
                    'sm_secclearlevel_code' => 'CONFIDENTIAL',
                    'sm_secclearlevel_name' => 'Confidential',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
                [
                    'sm_secclearlevel_id' => 30,
                    'sm_secclearlevel_code' => 'SECRET',
                    'sm_secclearlevel_name' => 'Secret',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
                [
                    'sm_secclearlevel_id' => 40,
                    'sm_secclearlevel_code' => 'TOP_SECRET',
                    'sm_secclearlevel_name' => 'Top Secret',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
                [
                    'sm_secclearlevel_id' => 50,
                    'sm_secclearlevel_code' => 'RESTRICTED',
                    'sm_secclearlevel_name' => 'Restricted',
                    'sm_secclearlevel_parent_sm_secclearlevel_id' => null,
                    'sm_secclearlevel_inactive' => 0,
                ],
            ]
        ],
    ];
}
