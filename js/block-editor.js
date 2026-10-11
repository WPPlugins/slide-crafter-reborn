(function (wp) {
    'use strict';

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var blockEditor = wp.blockEditor || wp.editor;
    var components = wp.components;
    var ServerSideRender = wp.serverSideRender;
    var data = window.slidecrafterrebornBlock || { slides: [], editUrl: '', newUrl: '', listUrl: '' };

    function slideOptions(includeEmpty) {
        var opts = includeEmpty ? [{ label: __('Select a slider…', 'slide-crafter-reborn'), value: '' }] : [];
        (data.slides || []).forEach(function (slide) {
            opts.push({ label: slide.title + ' (#' + slide.id + ')', value: slide.id });
        });
        return opts;
    }

    wp.blocks.registerBlockType('slide-crafter-reborn/slider', {
        edit: function (props) {
            var slideId = props.attributes.slideId || '';
            var blockProps = blockEditor.useBlockProps();
            var hasSlides = (data.slides || []).length > 0;

            var picker = hasSlides
                ? el(components.SelectControl, {
                    label: __('Slide to display', 'slide-crafter-reborn'),
                    value: slideId,
                    options: slideOptions(true),
                    onChange: function (value) { props.setAttributes({ slideId: value }); }
                })
                : null;

            var sidebar = el(blockEditor.InspectorControls, null,
                el(components.PanelBody, { title: __('Slider', 'slide-crafter-reborn'), initialOpen: true },
                    picker,
                    slideId ? el('p', null, el(components.ExternalLink, { href: data.editUrl + slideId }, __('Edit this slider', 'slide-crafter-reborn'))) : null,
                    el('p', null, el(components.ExternalLink, { href: data.newUrl }, __('Create a new slider', 'slide-crafter-reborn')))
                )
            );

            if (!slideId) {
                return el('div', blockProps,
                    sidebar,
                    el(components.Placeholder, {
                        icon: 'images-alt2',
                        label: __('Slide Crafter', 'slide-crafter-reborn'),
                        instructions: hasSlides
                            ? __('Choose which slider to display.', 'slide-crafter-reborn')
                            : __('You have not created any slider yet.', 'slide-crafter-reborn')
                    },
                        picker,
                        el(components.Button, { variant: hasSlides ? 'tertiary' : 'primary', href: data.newUrl, target: '_blank', rel: 'noopener' },
                            __('Create a slider', 'slide-crafter-reborn'))
                    )
                );
            }

            return el('div', blockProps,
                sidebar,
                el(ServerSideRender, {
                    block: 'slide-crafter-reborn/slider',
                    attributes: props.attributes,
                    EmptyResponsePlaceholder: function () {
                        return el(components.Placeholder, { icon: 'images-alt2', label: __('Slide Crafter', 'slide-crafter-reborn'), instructions: __('This slider is empty or unavailable.', 'slide-crafter-reborn') });
                    }
                })
            );
        },
        save: function () {
            return null;
        }
    });
}(window.wp));
