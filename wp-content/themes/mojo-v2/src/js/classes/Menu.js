// Menu plein écran. Accessibilité : les liens d'ouverture et de fermeture se comportent
// comme des boutons (Entrée, Espace, état ouvert/fermé annoncé), le focus entre dans
// le menu à l'ouverture, reste dedans tant qu'il est ouvert (Tab / Maj+Tab), Échap le
// ferme et le focus revient sur le bouton d'ouverture. Fermé, le menu est « inert » :
// ses liens ne sont plus atteignables au clavier ni lus par les lecteurs d'écran.
const MENU_ID = 'siteMenu';
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

class MenuClass{

    constructor() {
        this.e_keydown = this.e_keydown.bind(this);
    }

    initialize() {
        this.menu       = document.querySelector('.menu');
        this.links      = this.menu.querySelectorAll('.menu__mainItem');
        this.openMenu   = document.querySelectorAll('.openMenu');
        this.closeMenu  = document.querySelector('.closeMenu');
        this.isOpen     = false;
        this.returnFocus = null;

        this.menu.id = this.menu.id || MENU_ID;
        this.menu.setAttribute('aria-label', this.menu.querySelector('.menu__title')?.textContent.trim() || 'Menu');
        this.menu.inert = true;

        this.openMenu.forEach((link) => this.asButton(link, true));
        this.asButton(this.closeMenu, false);
        if (!this.closeMenu.getAttribute('aria-label')) {
            this.closeMenu.setAttribute('aria-label', this.closeMenu.getAttribute('title') || 'Close menu');
        }

        this.setEvents();
        return this;
    }

    // Lien « #menu » présenté comme un bouton ; Espace l'active comme Entrée.
    asButton(link, isToggle) {
        if (!link || link.dataset.menuButton) return;
        link.dataset.menuButton = '1';
        link.setAttribute('role', 'button');
        link.setAttribute('aria-controls', this.menu.id);
        if (isToggle) link.setAttribute('aria-expanded', String(this.isOpen));
        link.addEventListener('keydown', (e) => {
            if (e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); link.click(); }
        });
    }

    syncExpanded() {
        document.querySelectorAll('.openMenu').forEach((link) => link.setAttribute('aria-expanded', String(this.isOpen)));
    }

    update(data) {
        this.links.forEach(link => {
            if(link.getAttribute('href') === data.next.url.href){
                link.classList.add('menu__mainItem--current');
                link.setAttribute('aria-current', 'page');
            }
            else{
                link.classList.remove('menu__mainItem--current');
                link.removeAttribute('aria-current');
            }
        });

        let otherOpen = data.next.container.querySelectorAll('.openMenu');
        otherOpen.forEach((link) => {
            this.asButton(link, true);
            link.addEventListener('click', (e)=>{ this.e_clickopenMenu(e); } , false);
        })
        this.syncExpanded();
    }

    toggle(byKeyboard = false) {
        if(!this.isOpen) this.open(byKeyboard);
        else this.close();
    }

    open(byKeyboard = false) {
        if(this.isOpen) return;
        document.body.classList.add('menuOpen');
        this.isOpen = true;
        this.menu.inert = false;
        this.syncExpanded();

        this.returnFocus = document.activeElement;
        document.addEventListener('keydown', this.e_keydown, true);
        // Le menu glisse depuis le haut : focus sur le bouton de fermeture, sans faire défiler.
        // Cadre de focus seulement si le menu a été ouvert au clavier (pas au clic).
        requestAnimationFrame(() => this.closeMenu.focus({ preventScroll: true, focusVisible: byKeyboard }));

        window.lenis.stop();
    }

    close() {
        if(!this.isOpen) return;

        document.body.classList.remove('menuOpen');
        this.isOpen = false;
        this.afterClose(true);
        window.lenis.start();
    }

    // Changement de page (Barba) : fermeture sans transition, le focus suit la nouvelle page.
    closeQuick() {
        if(!this.isOpen) return;
        document.body.classList.add('menuNoTransition');
        setTimeout(()=> {
            document.body.classList.remove('menuOpen');
        },50)

        setTimeout(()=> {
            document.body.classList.remove('menuNoTransition');

        },200)
        this.isOpen = false;
        this.afterClose(false);
    }

    afterClose(restoreFocus) {
        document.removeEventListener('keydown', this.e_keydown, true);
        const hadFocus = this.menu.contains(document.activeElement);
        this.menu.inert = true;
        this.syncExpanded();

        if (restoreFocus && hadFocus) {
            const back = this.returnFocus && this.returnFocus.isConnected ? this.returnFocus : document.querySelector('.openMenu');
            if (back) back.focus({ preventScroll: true });
        }
        this.returnFocus = null;
    }

    e_keydown(e) {
        if (!this.isOpen) return;

        if (e.key === 'Escape' || e.key === 'Esc') {
            e.preventDefault();
            this.close();
            return;
        }

        if (e.key !== 'Tab') return;
        const items = [...this.menu.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetWidth || el.offsetHeight || el.getClientRects().length);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        const inside = this.menu.contains(document.activeElement);

        if (e.shiftKey && (document.activeElement === first || !inside)) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && (document.activeElement === last || !inside)) {
            e.preventDefault();
            first.focus();
        }
    }

    setEvents() {
        this.openMenu.forEach((link) => {
            link.addEventListener('click', (e)=>{ this.e_clickopenMenu(e); } , false);
        })

        this.closeMenu.addEventListener('click', (e)=>{ this.e_clickClose(e); } , false);
    }

    e_clickopenMenu(e) {
        e.preventDefault();
        // detail = 0 : « clic » déclenché par Entrée ou Espace.
        this.toggle(e.detail === 0);
    }

    e_clickClose(e) {
        e.preventDefault();
        this.close();
    }


    e_clickItem(e) {
        this.close();
        this.items.forEach(item => {
            item.classList.remove('active');
        });

        e.target.classList.add('active');
    }
}

let Menu = new MenuClass();

export default Menu;
