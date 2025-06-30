// admin/js/elementor-integration.js
(function($){
    'use strict';
    $(function(){
        var addButton = function(){
            var container = $('.elementor-panel-footer-sub-menu');
            if(!container.length || $('#gemini-elementor-ai').length){
                return;
            }
            var text = (geminiAiWriterAdmin && geminiAiWriterAdmin.elementorButtonText) || 'تولید محتوا با AI';
            var btn = $('<button id="gemini-elementor-ai" class="elementor-button elementor-button-success">'+ text +'</button>');
            btn.on('click', function(e){
                e.preventDefault();
                if (typeof window.geminiAiWriterOpenModal === 'function') {
                    window.geminiAiWriterOpenModal('blog-post');
                }
            });
            container.prepend(btn);
        };
        var tries = 0;
        var interval = setInterval(function(){
            if(tries > 10){ clearInterval(interval); return; }
            if($('.elementor-panel-footer-sub-menu').length){
                clearInterval(interval);
                addButton();
            }
            tries++;
        }, 1000);
    });
})(jQuery);
