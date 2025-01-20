jQuery(document).ready(function ($) {
    $('.getcode-btn').on('click', function (e) {
        e.preventDefault();
        var id = $(this).attr('data-id');
        $.ajax({
            url: '/wp-json/cps/v1/getcode',
            method: 'POST',
            data: {
                id: id,
            },
            success: function (response) {
                if(response.url){
                    // window.open(response.url);
                    var form = document.createElement("form");
                    form.setAttribute("method", "post");
                    form.setAttribute("action", response.url);
                    form.setAttribute("target", "getcode");
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = "code";
                    input.value = response.param;
                    form.appendChild(input);
                    document.body.appendChild(form);
                    window.open(response.url, "getcode");
                    form.submit();
                    document.body.removeChild(form);
                }else if(response.code){
                    $("#code-" + id).html("<b>" + response.code + "</b>");
                }else{
                    $("#code-" + id).html("erreur");
                }
            }
        });
    });
});