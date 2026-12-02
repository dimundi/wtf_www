document.addEventListener('DOMContentLoaded',()=>{
 const table=document.querySelector('#wtfp-products');if(!table)return;
 const percent=document.querySelector('[name="wtfp[percent]"]');
 const rows=[...table.querySelectorAll('tbody tr')];
 const preview=()=>rows.forEach(row=>{
  const regular=Number(row.dataset.regular), input=row.querySelector('input[type=number]');
  const selected=row.querySelector('input[type=checkbox]').checked;
  const price=input.value!==''?Number(input.value):percent.value!==''?regular*(1-Number(percent.value)/100):null;
  row.querySelector('.wtfp-preview').textContent=!selected?'—':price===null?'Bez zmiany ceny':price<=0||price>=regular?'Nieprawidłowa cena':`${price.toFixed(2)} zł (−${Math.round((1-price/regular)*100)}%)`;
 });
 document.querySelector('#wtfp-game').addEventListener('change',e=>rows.forEach(row=>{row.hidden=!!e.target.value&&!row.dataset.game.split(' ').includes(e.target.value);}));
 const deselect=row=>{row.querySelectorAll('input[type=number]').forEach(input=>{input.value='';});row.querySelectorAll('input[type=checkbox]').forEach(input=>{input.checked=false;});};
 for(const [id,checked] of [['wtfp-select-all',true],['wtfp-select-none',false]])document.getElementById(id).addEventListener('click',()=>{rows.filter(row=>!row.hidden).forEach(row=>{if(checked)row.querySelector('input[type=checkbox]').checked=true;else deselect(row);});preview();});
 table.addEventListener('input',e=>{
  const row=e.target.closest('tbody tr');if(!row)return;
  if(e.target.type==='number'&&e.target.value!=='')row.querySelector('input[type=checkbox]').checked=true;
  if(e.target===row.querySelector('input[type=checkbox]')&&!e.target.checked)deselect(row);
  preview();
 });percent.addEventListener('input',preview);preview();
});
