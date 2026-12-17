document.addEventListener('DOMContentLoaded',()=>{const toggle=document.querySelector('.menu-toggle'),nav=document.querySelector('.main-nav');if(toggle&&nav)toggle.addEventListener('click',()=>{const open=nav.classList.toggle('open');toggle.setAttribute('aria-expanded',String(open));});document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm))e.preventDefault();}));});
/* Progressive reveal animations; respects reduced-motion preferences. */
document.addEventListener('DOMContentLoaded', () => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion || !('IntersectionObserver' in window)) return;
  const targets = document.querySelectorAll('.section-head,.category-tile,.product-card,.why-item,.split-promo,.testimonial,.form-card,.summary-card,.order-card');
  targets.forEach((el, index) => {
    el.classList.add('reveal-ready');
    if (el.matches('.category-tile,.product-card,.why-item')) el.style.setProperty('--reveal-delay', `${Math.min(index % 4, 3) * 65}ms`);
  });
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    });
  }, { threshold: .08, rootMargin: '0px 0px -25px 0px' });
  targets.forEach(el => observer.observe(el));
});
