import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
let motion;

function animatePage() {
    motion?.revert();
    motion = gsap.matchMedia();
    motion.add('(prefers-reduced-motion: no-preference)', () => {
        const intro = document.querySelector('.intro, .access-title, .desk-banner');
        if (intro) gsap.from(intro.querySelectorAll(":scope > :not(.office-photo)"), { y: 14, opacity: 0, duration: .56, stagger: .08, ease: 'power2.out', clearProps: 'transform,opacity' });
        const art = document.querySelector('.inset-art');
        if (!art) return;
        gsap.timeline({scrollTrigger: {trigger: art, start: 'top bottom', end: 'bottom top', scrub: .4}})
            .fromTo(art, {scale:.8, opacity:.2}, {scale:1, opacity:1, duration:1})
            .to(art, {opacity:.2, duration:.45}, 2);
        gsap.from('.reveal span', {opacity:.1, stagger:.08, scrollTrigger: {trigger:'.reveal',start:'top 95%',end:'clamp(bottom 85%)',scrub:.3}});
        const strip = gsap.to('.ticker div', {xPercent:-100/6, duration:32, ease:'none', repeat:-1});
        const toggle = document.querySelector('.ticker button');
        const pause = () => {
            strip.paused(!strip.paused());
            toggle.textContent = strip.paused() ? 'Reprendre' : 'Pause';
        };
        toggle.addEventListener('click', pause);
        return () => toggle.removeEventListener('click', pause);
    });
}

document.addEventListener('livewire:navigating', () => motion?.revert());
document.addEventListener('livewire:navigated', animatePage);
if (!motion) animatePage();
