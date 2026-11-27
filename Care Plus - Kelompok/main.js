// Event global dan render awal. Harus dimuat paling akhir
addEventListener('hashchange',()=>{const v=location.hash.slice(1);if(['home','login','app'].includes(v)&&v!==S.view){S.view=v;render()}});
addEventListener('storage',()=>{if(!document.activeElement.matches('input,textarea,select')){db=load();render()}});
setInterval(()=>{if(S.view==='app'&&!document.activeElement.matches('input,textarea,select')){db=load();const y=scrollY;render();scrollTo(0,y);const h=$('#ch');if(h)h.scrollTop=1e5}},4000);
render();
