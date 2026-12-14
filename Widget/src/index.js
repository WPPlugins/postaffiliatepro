(function (blocks, blockEditor, components, i18n, element) {
    var el = element.createElement;
    var __ = i18n.__;
    var registerBlockType = blocks.registerBlockType;
    var useBlockProps = blockEditor.useBlockProps;
    var InspectorControls = blockEditor.InspectorControls;
    var RichText = blockEditor.RichText;
    var PanelBody = components.PanelBody;
    var PanelRow = components.PanelRow;
    var SelectControl = components.SelectControl;
    var ToggleControl = components.ToggleControl;
    var RangeControl = components.RangeControl;
    var TextareaControl = components.TextareaControl;
    var Placeholder = components.Placeholder;

    var ORDER_BY_OPTIONS = [
        {label: __('Name', 'postaffiliatepro'), value: 'name'},
        {label: __('Sales count', 'postaffiliatepro'), value: 'salesCount'},
        {label: __('Commissions', 'postaffiliatepro'), value: 'commissions'},
        {label: __('Raw clicks',  'postaffiliatepro'), value: 'clicksRaw'}
    ];

    var TEMPLATE_VARS =
        '{$firstname}, {$lastname}, {$userid}, {$parentuserid}, ' +
        '{$clicksRaw}, {$salesCount}, {$commissions}, {$data1} … {$data25}';

    registerBlockType('postaffiliatepro/top-affiliates', {
        edit: function (props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var title = attributes.title;
            var refreshInterval = attributes.refreshInterval;
            var orderBy = attributes.orderBy;
            var orderAsc = attributes.orderAsc;
            var limit = attributes.limit;
            var rowTemplate = attributes.rowTemplate;

            var blockProps = useBlockProps({
                className: 'wp-block-postaffiliatepro-top-affiliates'
            });

            var currentOrderLabel = ORDER_BY_OPTIONS.reduce(function (found, opt) {
                return opt.value === orderBy ? opt.label : found;
            }, orderBy);

            return [
                el(InspectorControls, {key: 'inspector'},

                    el(PanelBody, {
                            title: __('Display settings', 'postaffiliatepro'),
                            initialOpen: true
                        },
                        el(PanelRow, null,
                            el(RangeControl, {
                                label: __('Number of affiliates', 'postaffiliatepro'),
                                help: __('Maximum rows to display.', 'postaffiliatepro'),
                                value: limit,
                                onChange: function (v) {setAttributes({limit: v});},
                                min: 1,
                                max: 100
                            })
                        ),
                        el(PanelRow, null,
                            el(SelectControl, {
                                label: __('Order by', 'postaffiliatepro'),
                                value: orderBy,
                                options: ORDER_BY_OPTIONS,
                                onChange: function (v) {setAttributes({orderBy: v});}
                            })
                        ),
                        el(PanelRow, null,
                            el(ToggleControl, {
                                label: __('Ascending order', 'postaffiliatepro'),
                                help: orderAsc
                                    ? __('Lowest first.', 'postaffiliatepro')
                                    : __('Highest first (default).', 'postaffiliatepro'),
                                checked: orderAsc,
                                onChange: function (v) {setAttributes({orderAsc: v});}
                            })
                        )
                    ),

                    el(PanelBody, {
                            title: __('Cache settings', 'postaffiliatepro'),
                            initialOpen: false
                        },
                        el(PanelRow, null,
                            el(RangeControl, {
                                label: __('Refresh interval (minutes)', 'postaffiliatepro'),
                                help: __('How long affiliate data is cached before fetching again.', 'postaffiliatepro'),
                                value: refreshInterval,
                                onChange: function (v) {setAttributes({refreshInterval: v});},
                                min: 5,
                                max: 1440
                            })
                        )
                    ),

                    el(PanelBody, {
                            title: __('Row template', 'postaffiliatepro'),
                            initialOpen: false
                        },
                        el(TextareaControl, {
                            label: __('Template', 'postaffiliatepro'),
                            help: __('Available variables: ', 'postaffiliatepro') + TEMPLATE_VARS,
                            value: rowTemplate,
                            onChange: function (v) {setAttributes({rowTemplate: v});},
                            rows: 5
                        })
                    )
                ),

                // Canvas preview
                el('div', Object.assign({key: 'block'}, blockProps),
                    el(RichText, {
                        tagName: 'h2',
                        className: 'wp-block-postaffiliatepro-top-affiliates__title',
                        placeholder: __('Top Affiliates', 'postaffiliatepro'),
                        value: title,
                        onChange: function (v) {setAttributes({title: v});},
                        allowedFormats: []
                    }),
                    el(Placeholder, {
                            icon: 'groups',
                            label: __('Top Affiliates', 'postaffiliatepro'),
                            instructions: __('Affiliate data is loaded on the frontend. Configure display settings in the sidebar.', 'postaffiliatepro')
                        },
                        el('ul', {className: 'wp-block-postaffiliatepro-top-affiliates__preview-meta'},
                            el('li', null, __('Order by:', 'postaffiliatepro'), ' ', el('strong', null, currentOrderLabel)),
                            el('li', null, __('Limit:', 'postaffiliatepro'), ' ', el('strong', null, limit)),
                            el('li', null, __('Refresh every:', 'postaffiliatepro'), ' ', el('strong', null, refreshInterval + ' ' + __('min', 'postaffiliatepro')))
                        )
                    )
                )
            ];
        },

        // Server-side rendered – no static HTML to save.
        save: function () {
            return null;
        }
    });

})(
    window.wp.blocks,
    window.wp.blockEditor,
    window.wp.components,
    window.wp.i18n,
    window.wp.element
);