// ===============================
// EventSphere Main JavaScript
// ===============================

const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", () => {
        navLinks.classList.toggle("show");
        menuToggle.setAttribute("aria-expanded", navLinks.classList.contains("show"));
    });
}

if (navLinks) {
    document.querySelectorAll(".nav-links a").forEach((link) => {
        link.addEventListener("click", () => {
            if (navLinks.classList.contains("show")) {
                navLinks.classList.remove("show");
                if (menuToggle) {
                    menuToggle.setAttribute("aria-expanded", "false");
                }
            }
        });
    });
}

const header = document.querySelector(".header");

if (header) {
    window.addEventListener("scroll", () => {
        header.style.boxShadow = window.scrollY > 20
            ? "0 8px 25px rgba(0,0,0,.08)"
            : "0 2px 10px rgba(0,0,0,.05)";
    });
}

document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute("href"));
        if (target) {
            target.scrollIntoView({ behavior: "smooth" });
        }
    });
});

const topBtn = document.createElement("button");
topBtn.innerHTML = "↑";
topBtn.id = "topBtn";
document.body.appendChild(topBtn);

window.addEventListener("scroll", () => {
    topBtn.classList.toggle("show", window.scrollY > 300);
});

topBtn.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
});
const profileImage = document.getElementById("profileImage");

if(profileImage){

    profileImage.addEventListener("change",function(){

        if(this.files.length){

            document.getElementById("previewImage").src =
                URL.createObjectURL(this.files[0]);

        }

    });

}
/* =============================
   Mobile Navigation
============================= */

const menuBtn = document.querySelector(".menu-toggle");
const nav = document.querySelector(".nav-links");

if(menuBtn){

    menuBtn.addEventListener("click",()=>{

        nav.classList.toggle("show");

    });

}


/* =============================
   Scroll To Top Button
============================= */

const topBtn = document.getElementById("topBtn");

window.addEventListener("scroll",()=>{

    if(window.scrollY>300){

        topBtn.classList.add("show");

    }else{

        topBtn.classList.remove("show");

    }

});

topBtn.onclick=function(){

    window.scrollTo({

        top:0,

        behavior:"smooth"

    });

};


/* =============================
   Fade Animation
============================= */

const observer=new IntersectionObserver(entries=>{

    entries.forEach(entry=>{

        if(entry.isIntersecting){

            entry.target.classList.add("fade-up");

        }

    });

});

document.querySelectorAll(".event-card,.feature-card,.food-card,.package-card,.step-card,.testimonial,.stat-card").forEach(el=>{

    observer.observe(el);

});