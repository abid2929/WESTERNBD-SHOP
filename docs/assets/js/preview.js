(function(){
  var cache={};
  window.__nwFetch=window.fetch.bind(window);
  function load(n){ if(!cache[n]) cache[n]=window.__nwFetch(n+'.json').then(function(r){return r.json();}); return cache[n]; }
  function res(d){ return Promise.resolve(new Response(JSON.stringify(d),{headers:{'Content-Type':'application/json'}})); }
  window.fetch=function(u,o){
    u=String(u);
    if(u.indexOf('api/search')===0){ var q=decodeURIComponent((u.split('q=')[1]||'')).toLowerCase();
      return load('search').then(function(a){return res(a.filter(function(p){return (p.name+' '+p.cat).toLowerCase().indexOf(q)>-1;}).slice(0,6));}); }
    if(u.indexOf('api/products')===0){ var ids=(u.split('ids=')[1]||'').split(',').map(Number);
      return load('cards').then(function(a){return res(a.filter(function(p){return ids.indexOf(p.id)>-1;}));}); }
    if(u.indexOf('api/subscribe')===0) return res({ok:true,msg:'Thank you! You are subscribed.'});
    return window.__nwFetch(u,o);
  };
  function note(t){
    var d=document.createElement('div');
    d.style.cssText='position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px';
    d.innerHTML='<div style="background:#fff;max-width:380px;padding:24px 22px;border-radius:14px;text-align:center;font:16px/1.6 \'Hind Siliguri\',sans-serif;color:#111"><p style="margin:0 0 16px">'+t+'</p><button type="button" style="background:#0e0e10;color:#fff;border:0;border-radius:8px;padding:10px 22px;font-size:15px;cursor:pointer">ঠিক আছে</button></div>';
    d.addEventListener('click',function(e){ if(e.target===d||e.target.tagName==='BUTTON') d.remove(); });
    document.body.appendChild(d);
  }
  document.addEventListener('submit',function(e){
    var f=e.target; if(e.defaultPrevented) return;
    if(f.matches('[data-checkout]')){ e.preventDefault(); note('এটা প্রিভিউ লিংক। আপনার হোস্টিংয়ে সাইট বসানোর পর এখান থেকে অর্ডার সরাসরি অ্যাডমিন প্যানেলে যাবে।'); return; }
    if(f.matches('.trk')){ e.preventDefault(); note('অর্ডার ট্র্যাকিং আসল হোস্টিংয়ে বসানোর পর কাজ করবে।'); return; }
    if(f.matches('[data-filter]')){ e.preventDefault(); var c=f.querySelector('[name=cat]:checked')||f.querySelector('select[name=cat],input[type=hidden][name=cat]'), dp=f.querySelector('[name=dept]:checked')||f.querySelector('select[name=dept],input[type=hidden][name=dept]');
      var cv=c&&c.value, dv=dp&&dp.value; location.href = cv ? 'cat-'+cv+'.html' : (dv ? 'dept-'+dv+'.html' : 'shop.html'); return; }
    if(f.querySelector('[name=q]')){ e.preventDefault(); location.href='shop.html'; }
  });
})();
