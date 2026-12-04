jQuery(function($){
  $('.sgv-add').on('click',function(){var t=$(this).closest('p').prevAll('template').first(),tb=t.prevAll('table').first();
    var html=t.html().replace(/__I__/g,'n'+Date.now());tb.find('tbody').append(html);});
  $(document).on('click','.sgv-del',function(){$(this).closest('tr').remove();});
});
