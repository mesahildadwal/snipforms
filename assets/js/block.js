( function( blocks, element ) {
    var el = element.createElement;
    var __ = wp.i18n.__;

    blocks.registerBlockType( 'snipforms/contact-form', {
        title: __( 'SnipForms Contact Form', 'snipforms' ),
        icon: 'feedback',
        category: 'common',
        edit: function() {
            return el(
                'div',
                { className: 'snipforms-block-editor-preview', style: { padding: '15px', background: '#f0f0f1', border: '1px dashed #c3c4c7', textAlign: 'center' } },
                el( 'strong', {}, __( '[SnipForms Contact Form]', 'snipforms' ) ),
                el( 'p', {}, __( 'Your modern lightweight form will render here on the frontend.', 'snipforms' ) )
            );
        },
        save: function() {
            return null; // Rendered dynamically via PHP
        }
    } );
} )( window.wp.blocks, window.wp.element );