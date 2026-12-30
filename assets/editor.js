/* SPDX-License-Identifier: GPL-2.0-or-later */
(function (wp) {
    'use strict';
    const el = wp.element.createElement;
    const __ = wp.i18n.__;
    wp.blocks.registerBlockType('trakaksin/portfolio', {
        description: __('Display a WordPress.org author’s plugins and themes.', 'trakaksin-release-tracker'),
        edit: function (props) {
            return el('div', wp.blockEditor.useBlockProps({ className: 'trakaksin-block-editor' }),
                el('h3', { className: 'trakaksin-block-editor__title' }, __('Developer Portfolio', 'trakaksin-release-tracker')),
                el('div', { className: 'trakaksin-block-editor__fields' },
                el(wp.components.TextControl, {
                    label: __('WordPress.org author', 'trakaksin-release-tracker'),
                    help: __('Leave blank to use the author from Settings.', 'trakaksin-release-tracker'),
                    value: props.attributes.author || '',
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    onChange: function (author) { props.setAttributes({ author: author || undefined }); }
                }),
                el(wp.components.SelectControl, {
                    label: __('Portfolio type', 'trakaksin-release-tracker'),
                    value: props.attributes.type || '',
                    options: [
                        { label: __('Use settings', 'trakaksin-release-tracker'), value: '' },
                        { label: __('Plugins', 'trakaksin-release-tracker'), value: 'plugins' },
                        { label: __('Themes', 'trakaksin-release-tracker'), value: 'themes' },
                        { label: __('Plugins and themes', 'trakaksin-release-tracker'), value: 'all' }
                    ],
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    onChange: function (type) { props.setAttributes({ type: type || undefined }); }
                }),
                el(wp.components.SelectControl, {
                    label: __('Sort by', 'trakaksin-release-tracker'),
                    value: props.attributes.sort || '',
                    options: [
                        { label: __('Use settings', 'trakaksin-release-tracker'), value: '' },
                        { label: __('Last updated', 'trakaksin-release-tracker'), value: 'last_updated' },
                        { label: __('Name', 'trakaksin-release-tracker'), value: 'name' },
                        { label: __('Rating', 'trakaksin-release-tracker'), value: 'rating' },
                        { label: __('Active installs', 'trakaksin-release-tracker'), value: 'active_installs' }
                    ],
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    onChange: function (sort) { props.setAttributes({ sort: sort || undefined }); }
                }),
                el(wp.components.SelectControl, {
                    label: __('Order', 'trakaksin-release-tracker'),
                    value: props.attributes.order || '',
                    options: [
                        { label: __('Use settings', 'trakaksin-release-tracker'), value: '' },
                        { label: __('Ascending', 'trakaksin-release-tracker'), value: 'asc' },
                        { label: __('Descending', 'trakaksin-release-tracker'), value: 'desc' }
                    ],
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    onChange: function (order) { props.setAttributes({ order: order || undefined }); }
                })
                ),
                el('p', { className: 'trakaksin-block-editor__help' }, __('The live portfolio appears on the published page. Configure API access and display defaults under Trakaksin → Settings.', 'trakaksin-release-tracker'))
            );
        },
        save: function () { return null; }
    });
}(window.wp));
