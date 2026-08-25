(function (blocks, element, i18n, blockEditor, components) {
    var registerBlockType = blocks.registerBlockType;
    var createElement     = element.createElement;
    var __                = i18n.__;
    var InspectorControls = blockEditor.InspectorControls;
    var useBlockProps     = blockEditor.useBlockProps
        ? blockEditor.useBlockProps
        : function () { return {}; };
    var PanelBody         = components.PanelBody;
    var SelectControl     = components.SelectControl;
    var data              = window.slidecrafterrebornBlock || { slides: [], editUrl: '' };

    function slideOptions() {
        var opts = [{ label: __('Select a slider…', 'slide-crafter-reborn'), value: '' }];
        (data.slides || []).forEach(function (slide) {
            opts.push({ label: slide.title + ' (#' + slide.id + ')', value: slide.id });
        });
        return opts;
    }

    registerBlockType('slide-crafter-reborn/slider', {
        edit: function (props) {
            var slideId = props.attributes.slideId || '';
            var blockProps = useBlockProps({ className: 'slidecrafterreborn-block-placeholder' });
            var selected = (data.slides || []).filter(function (s) { return String(s.id) === String(slideId); })[0];

            return createElement(
                'div',
                blockProps,
                createElement(
                    InspectorControls,
                    null,
                    createElement(
                        PanelBody,
                        { title: __('Slider', 'slide-crafter-reborn'), initialOpen: true },
                        createElement(SelectControl, {
                            label: __('Slide to display', 'slide-crafter-reborn'),
                            value: slideId,
                            options: slideOptions(),
                            onChange: function (value) {
                                props.setAttributes({ slideId: value });
                            }
                        })
                    )
                ),
                createElement('p', null,
                    createElement('strong', null, __('Slide Crafter Reborn', 'slide-crafter-reborn'))
                ),
                selected
                    ? createElement('p', { className: 'description' },
                        __('Front-end preview: ', 'slide-crafter-reborn') + selected.title)
                    : createElement('p', { className: 'description' },
                        __('Choose a slider in the block sidebar. Create sliders under Slides.', 'slide-crafter-reborn')),
                createElement(SelectControl, {
                    label: __('Slide', 'slide-crafter-reborn'),
                    value: slideId,
                    options: slideOptions(),
                    onChange: function (value) {
                        props.setAttributes({ slideId: value });
                    }
                })
            );
        },
        save: function () {
            return null;
        }
    });
}(
    window.wp.blocks,
    window.wp.element,
    window.wp.i18n,
    window.wp.blockEditor || window.wp.editor,
    window.wp.components
));
