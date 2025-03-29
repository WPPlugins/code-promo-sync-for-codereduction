const menu = document.querySelector('.brand-category-list');

menu.addEventListener('click', (e)=>{

  let listItem = e.target;
  
  if(menu.classList.contains('open'))
    menu.prepend(listItem);
  
  listItem.closest('ul').classList.toggle('open');
  
})