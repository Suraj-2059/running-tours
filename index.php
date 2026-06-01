<?php require_once __DIR__ . '/config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nepal Running Tours — Himalayan Adventure Specialists</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root{
  --gold:#c9952a;
  --gold-light:#e8b84b;
  --gold-pale:#f5e6c0;
  --ember:#e85f2a;
  --bg:#070b14;
  --surface:#0e1520;
  --card:#141c2b;
  --card2:#1a2538;
  --text:#f0ece4;
  --muted:#8d9bb0;
  --border:rgba(201,149,42,0.2);
  --white:#ffffff;
  --font-display:'Cormorant Garamond',serif;
  --font-body:'Outfit',sans-serif;
}

*{margin:0;padding:0;box-sizing:border-box;}
html{scroll-behavior:smooth;}

body{
  background:var(--bg);
  color:var(--text);
  font-family:var(--font-body);
  overflow-x:hidden;
}

/* ============ SCROLLBAR ============ */
::-webkit-scrollbar{width:4px;}
::-webkit-scrollbar-track{background:var(--bg);}
::-webkit-scrollbar-thumb{background:var(--gold);border-radius:2px;}

/* ============ HEADER ============ */
header{
  position:fixed;
  top:0;width:100%;z-index:999;
  transition:background .4s,backdrop-filter .4s,padding .4s;
  padding:0;
}

header.scrolled{
  background:rgba(7,11,20,0.92);
  backdrop-filter:blur(20px);
  border-bottom:1px solid var(--border);
}

.topbar{
  background:#040810;
  padding:7px 0;
  border-bottom:1px solid rgba(255,255,255,0.04);
}

.topbar-inner{
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.topbar-left{
  display:flex;
  gap:20px;
  font-size:12px;
  color:var(--muted);
  letter-spacing:.3px;
}

.topbar-left span{
  display:flex;
  align-items:center;
  gap:6px;
  cursor:pointer;
  transition:color .3s;
}

.topbar-left span:hover{color:var(--gold);}

.topbar-right{
  font-size:12px;
  color:var(--gold-light);
  letter-spacing:.5px;
  font-weight:500;
}

.container{
  width:90%;
  max-width:1260px;
  margin:auto;
}

nav{
  display:flex;
  justify-content:space-between;
  align-items:center;
  padding:22px 0;
}

.logo{
  display:flex;
  align-items:center;
  gap:12px;
  line-height:1;
}

.logo img{
  width:44px;
  height:44px;
  object-fit:contain;
  display:block;
}

.logo-text{
  display:flex;
  flex-direction:column;
  gap:2px;
  text-transform:uppercase;
}

.logo-top{
  font-family:var(--font-display);
  font-size:1rem;
  font-weight:800;
  letter-spacing:1px;
  color:var(--white);
}

.logo-sub{
  font-size:0.72rem;
  letter-spacing:2px;
  color:var(--gold-light);
  font-weight:700;
  position:relative;
}

.logo-sub::before{
  content:'';
  position:absolute;
  left:0;
  bottom:-6px;
  width:28px;
  height:2px;
  background:var(--gold);
  border-radius:2px;
}

.nav-links{
  display:flex;
  list-style:none;
  gap:36px;
  align-items:center;
}

.nav-links>li{
  position:relative;
}

.nav-links>li>a{
  color:rgba(240,236,228,0.85);
  text-decoration:none;
  font-size:14px;
  font-weight:500;
  letter-spacing:.5px;
  text-transform:uppercase;
  transition:color .3s;
  padding:4px 0;
}

.nav-links>li>a::after{
  content:'';
  position:absolute;
  bottom:-2px;left:0;
  width:0;height:1px;
  background:var(--gold);
  transition:width .3s;
}

.nav-links>li>a:hover{color:var(--gold);}
.nav-links>li>a:hover::after{width:100%;}

/* Dropdown */
.dropdown-menu{
  position:absolute;
  top:calc(100% + 18px);
  left:-20px;
  min-width:200px;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:12px;
  overflow:hidden;
  opacity:0;
  visibility:hidden;
  transform:translateY(10px);
  transition:.3s;
  box-shadow:0 20px 60px rgba(0,0,0,0.5);
}

.dropdown-menu::before{
  content:'';
  position:absolute;
  top:-6px;left:28px;
  width:12px;height:12px;
  background:var(--card);
  border-top:1px solid var(--border);
  border-left:1px solid var(--border);
  transform:rotate(45deg);
}

.dropdown-menu li{list-style:none;}

.dropdown-menu a{
  display:block;
  padding:12px 22px;
  color:var(--muted);
  text-decoration:none;
  font-size:13px;
  font-weight:500;
  letter-spacing:.3px;
  transition:.3s;
  border-bottom:1px solid rgba(255,255,255,0.04);
}

.dropdown-menu a:last-child{border:none;}
.dropdown-menu a:hover{color:var(--gold);background:rgba(201,149,42,0.07);padding-left:28px;}

.dropdown:hover .dropdown-menu{
  opacity:1;
  visibility:visible;
  transform:translateY(0);
}

/* Register Button */
.nav-register{
  display:flex;
  align-items:center;
  gap:12px;
}

.btn-register{
  position:relative;
  padding:11px 26px;
  background:transparent;
  color:var(--gold);
  border:1px solid var(--gold);
  border-radius:6px;
  font-family:var(--font-body);
  font-size:13px;
  font-weight:600;
  letter-spacing:1px;
  text-transform:uppercase;
  cursor:pointer;
  transition:.3s;
  overflow:hidden;
}

.btn-register::before{
  content:'';
  position:absolute;
  inset:0;
  background:var(--gold);
  transform:scaleX(0);
  transform-origin:left;
  transition:transform .35s ease;
  z-index:0;
}

.btn-register:hover::before{transform:scaleX(1);}
.btn-register:hover{color:#000;}
.btn-register span{position:relative;z-index:1;}

/* ============ REGISTRATION PANEL ============ */
.reg-overlay{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,0.7);
  backdrop-filter:blur(8px);
  z-index:1100;
  opacity:0;
  pointer-events:none;
  transition:opacity .4s;
}

.reg-overlay.open{opacity:1;pointer-events:all;}

.reg-panel{
  position:fixed;
  top:0;right:0;
  width:480px;
  max-width:100%;
  height:100%;
  background:var(--surface);
  border-left:1px solid var(--border);
  z-index:1200;
  transform:translateX(100%);
  transition:transform .5s cubic-bezier(.16,1,.3,1);
  overflow-y:auto;
  padding:50px 44px;
}

.reg-panel.open{transform:translateX(0);}

.reg-close{
  position:absolute;
  top:24px;right:28px;
  background:none;
  border:1px solid var(--border);
  color:var(--muted);
  width:38px;height:38px;
  border-radius:50%;
  cursor:pointer;
  font-size:18px;
  display:flex;align-items:center;justify-content:center;
  transition:.3s;
}

.reg-close:hover{color:var(--gold);border-color:var(--gold);}

.reg-panel h2{
  font-family:var(--font-display);
  font-size:2.2rem;
  font-weight:600;
  color:var(--white);
  margin-bottom:6px;
}

.reg-panel .reg-sub{
  color:var(--muted);
  font-size:14px;
  margin-bottom:36px;
  line-height:1.6;
}

.reg-divider{
  width:40px;height:2px;
  background:var(--gold);
  margin-bottom:30px;
  border-radius:2px;
}

.reg-field{
  margin-bottom:20px;
}

.reg-field label{
  display:block;
  font-size:11px;
  letter-spacing:2px;
  text-transform:uppercase;
  color:var(--gold);
  margin-bottom:8px;
  font-weight:600;
}

.reg-field input,
.reg-field select,
.reg-field textarea{
  width:100%;
  padding:14px 16px;
  background:rgba(255,255,255,0.04);
  border:1px solid rgba(255,255,255,0.1);
  border-radius:8px;
  color:var(--text);
  font-family:var(--font-body);
  font-size:14px;
  outline:none;
  transition:.3s;
}

.reg-field input:focus,
.reg-field select:focus,
.reg-field textarea:focus{
  border-color:var(--gold);
  background:rgba(201,149,42,0.05);
}

.reg-field select option{background:var(--card);}

.reg-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}

.btn-submit-reg{
  width:100%;
  padding:15px;
  background:var(--gold);
  color:#000;
  border:none;
  border-radius:8px;
  font-family:var(--font-body);
  font-size:14px;
  font-weight:700;
  letter-spacing:1px;
  text-transform:uppercase;
  cursor:pointer;
  margin-top:10px;
  transition:.3s;
}

.btn-submit-reg:hover{background:var(--gold-light);transform:translateY(-2px);}

.reg-note{
  text-align:center;
  font-size:12px;
  color:var(--muted);
  margin-top:16px;
}

/* ============ HERO ============ */
.hero{
  height:100vh;
  position:relative;
  overflow:hidden;
}

.slide{
  position:absolute;
  inset:0;
  background-size:cover;
  background-position:center;
  opacity:0;
  transform:scale(1.05);
  transition:opacity 1.2s ease, transform 8s ease;
}

.slide.active{
  opacity:1;
  transform:scale(1);
}

.hero-overlay{
  position:absolute;
  inset:0;
  background:linear-gradient(
    to bottom,
    rgba(7,11,20,0.3) 0%,
    rgba(7,11,20,0.1) 40%,
    rgba(7,11,20,0.6) 70%,
    rgba(7,11,20,0.92) 100%
  );
}

.hero-content{
  position:relative;
  z-index:2;
  height:100%;
  display:flex;
  flex-direction:column;
  justify-content:center;
  align-items:flex-start;
  padding-top:80px;
}

.hero-eyebrow{
  display:inline-flex;
  align-items:center;
  gap:12px;
  font-size:11px;
  letter-spacing:4px;
  text-transform:uppercase;
  color:var(--gold);
  font-weight:600;
  margin-bottom:24px;
  opacity:0;
  animation:fadeUp .8s ease .4s forwards;
}

.hero-eyebrow::before{
  content:'';
  width:40px;height:1px;
  background:var(--gold);
}

.hero h1{
  font-family:var(--font-display);
  font-size:clamp(3rem,6.5vw,5.5rem);
  font-weight:600;
  line-height:1.1;
  color:var(--white);
  margin-bottom:24px;
  opacity:0;
  animation:fadeUp .8s ease .6s forwards;
  max-width:780px;
}

.hero h1 em{
  color:var(--gold);
  font-style:italic;
}

.hero p{
  font-size:1.1rem;
  color:rgba(240,236,228,0.75);
  max-width:520px;
  line-height:1.8;
  margin-bottom:40px;
  opacity:0;
  animation:fadeUp .8s ease .8s forwards;
}

.hero-actions{
  display:flex;
  gap:16px;
  align-items:center;
  opacity:0;
  animation:fadeUp .8s ease 1s forwards;
}

.btn-primary{
  display:inline-block;
  padding:16px 36px;
  background:var(--gold);
  color:#000;
  border-radius:6px;
  text-decoration:none;
  font-weight:700;
  font-size:13px;
  letter-spacing:1px;
  text-transform:uppercase;
  transition:.35s;
  position:relative;
  overflow:hidden;
}

.btn-primary:hover{
  background:var(--gold-light);
  transform:translateY(-3px);
  box-shadow:0 12px 30px rgba(201,149,42,0.4);
}

.btn-ghost{
  display:inline-flex;
  align-items:center;
  gap:10px;
  padding:16px 28px;
  border:1px solid rgba(240,236,228,0.3);
  color:var(--text);
  border-radius:6px;
  text-decoration:none;
  font-weight:500;
  font-size:13px;
  letter-spacing:.5px;
  text-transform:uppercase;
  transition:.35s;
}

.btn-ghost:hover{
  border-color:var(--gold);
  color:var(--gold);
}

.btn-ghost svg{transition:transform .3s;}
.btn-ghost:hover svg{transform:translateX(4px);}

/* Slide indicators */
.slide-indicators{
  position:absolute;
  bottom:40px;left:0;right:0;
  display:flex;
  justify-content:center;
  gap:8px;
  z-index:3;
}

.indicator{
  width:28px;height:3px;
  background:rgba(255,255,255,0.25);
  border-radius:2px;
  cursor:pointer;
  transition:.4s;
}

.indicator.active{
  width:56px;
  background:var(--gold);
}

/* Hero scroll hint */
.scroll-hint{
  position:absolute;
  bottom:44px;
  right:5%;
  z-index:3;
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:8px;
  color:var(--muted);
  font-size:11px;
  letter-spacing:3px;
  text-transform:uppercase;
  writing-mode:vertical-rl;
}

.scroll-line{
  width:1px;
  height:60px;
  background:linear-gradient(to bottom, var(--gold), transparent);
  animation:scrollLine 2s ease infinite;
}

@keyframes scrollLine{
  0%{transform:scaleY(0);transform-origin:top;}
  50%{transform:scaleY(1);transform-origin:top;}
  51%{transform:scaleY(1);transform-origin:bottom;}
  100%{transform:scaleY(0);transform-origin:bottom;}
}



/* ============ SECTIONS ============ */
section{padding:100px 0;}

.section-tag{
  display:inline-flex;
  align-items:center;
  gap:10px;
  font-size:11px;
  letter-spacing:4px;
  text-transform:uppercase;
  color:var(--gold);
  font-weight:600;
  margin-bottom:16px;
}

.section-tag::before{
  content:'';
  width:30px;height:1px;
  background:var(--gold);
}

.section-title{
  font-family:var(--font-display);
  font-size:clamp(2.2rem,4vw,3.4rem);
  font-weight:600;
  color:var(--white);
  line-height:1.15;
  margin-bottom:16px;
}

.section-title em{color:var(--gold);font-style:italic;}

.section-sub{
  color:var(--muted);
  font-size:15px;
  line-height:1.8;
  max-width:520px;
}

/* ============ ABOUT ============ */
#about{background:var(--surface);}

.about-layout{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:80px;
  align-items:center;
}

.about-image-stack{
  position:relative;
  height:560px;
}

.about-img-main{
  position:absolute;
  top:0;left:0;
  width:75%;height:80%;
  background:url('images/hero5.jpeg') center/cover;
  border-radius:16px;
  filter:brightness(0.9);
}

.about-img-accent{
  position:absolute;
  bottom:0;right:0;
  width:55%;height:55%;
  background:url('images/hero6.jpeg') center/cover;
  border-radius:16px;
  border:4px solid var(--bg);
  filter:brightness(0.85);
}

.about-badge{
  position:absolute;
  top:30px;right:16%;
  background:var(--gold);
  color:#000;
  padding:16px 22px;
  border-radius:12px;
  text-align:center;
  font-weight:700;
}

.about-badge strong{display:block;font-size:2rem;line-height:1;}
.about-badge span{font-size:10px;letter-spacing:2px;text-transform:uppercase;}

.about-right{}

.about-features{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:20px;
  margin-top:40px;
}

.feature-card{
  background:var(--card);
  border:1px solid var(--border);
  border-radius:12px;
  padding:22px;
  transition:.3s;
}

.feature-card:hover{
  border-color:var(--gold);
  transform:translateY(-4px);
}

.feature-icon{
  width:44px;height:44px;
  background:rgba(201,149,42,0.12);
  border-radius:10px;
  display:flex;align-items:center;justify-content:center;
  font-size:20px;
  margin-bottom:14px;
}

.feature-card h4{
  font-size:14px;
  font-weight:600;
  color:var(--white);
  margin-bottom:6px;
}

.feature-card p{
  font-size:12px;
  color:var(--muted);
  line-height:1.6;
}

/* ============ PACKAGES ============ */
#packages{background:var(--bg);}

.packages-header{
  display:flex;
  justify-content:space-between;
  align-items:flex-end;
  margin-bottom:60px;
}

.package-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:24px;
}

.package-card{
  position:relative;
  border-radius:20px;
  overflow:hidden;
  background:var(--card);
  border:1px solid var(--border);
  transition:.4s cubic-bezier(.16,1,.3,1);
  cursor:pointer;
  display:flex;
  flex-direction:column;
}

.package-card:hover{
  transform:translateY(-12px);
  border-color:var(--gold);
  box-shadow:0 30px 80px rgba(0,0,0,0.5);
}

.pkg-image{
  position:relative;
  height:260px;
  overflow:hidden;
}

.pkg-image img{
  width:100%;height:100%;
  object-fit:cover;
  transition:transform .6s;
  display:block;
}

.package-card:hover .pkg-image img{transform:scale(1.08);}

.pkg-difficulty{
  position:absolute;
  top:16px;left:16px;
  padding:5px 12px;
  border-radius:99px;
  font-size:11px;
  font-weight:700;
  letter-spacing:1px;
  text-transform:uppercase;
}

.diff-moderate{background:rgba(232,179,75,0.9);color:#000;}
.diff-hard{background:rgba(232,95,42,0.9);color:#fff;}
.diff-extreme{background:rgba(160,30,30,0.9);color:#fff;}

.pkg-format-tag{
  position:absolute;
  top:16px;right:16px;
  background:rgba(7,11,20,0.75);
  backdrop-filter:blur(8px);
  border:1px solid rgba(255,255,255,0.15);
  padding:5px 12px;
  border-radius:99px;
  font-size:11px;
  color:var(--text);
  font-weight:500;
}

.pkg-body{
  padding:24px;
  display:flex;
  flex-direction:column;
  flex:1;
}

.pkg-title{
  font-family:var(--font-display);
  font-size:1.5rem;
  font-weight:600;
  color:var(--white);
  margin-bottom:6px;
  line-height:1.2;
}

.pkg-destination{
  font-size:12px;
  color:var(--gold);
  letter-spacing:1.5px;
  text-transform:uppercase;
  font-weight:600;
  margin-bottom:14px;
  display:flex;
  align-items:center;
  gap:6px;
}

.pkg-destination::before{content:'◎';font-size:10px;}

.pkg-description{
  font-size:13px;
  color:var(--muted);
  line-height:1.7;
  margin-bottom:20px;
}

.pkg-specs{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:0;
  border:1px solid var(--border);
  border-radius:10px;
  overflow:hidden;
  margin-bottom:20px;
}

.spec-item{
  padding:12px 10px;
  text-align:center;
  border-right:1px solid var(--border);
}

.spec-item:last-child{border:none;}

.spec-val{
  font-size:15px;
  font-weight:700;
  color:var(--gold-light);
  display:block;
  margin-bottom:3px;
}

.spec-key{
  font-size:10px;
  color:var(--muted);
  text-transform:uppercase;
  letter-spacing:1px;
}

.pkg-footer{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-top:auto;
}

.pkg-price{
  display:flex;
  flex-direction:column;
}

.pkg-price-from{
  font-size:10px;
  color:var(--muted);
  text-transform:uppercase;
  letter-spacing:1px;
}

.pkg-price-val{
  font-family:var(--font-display);
  font-size:1.6rem;
  font-weight:700;
  color:var(--white);
}

.btn-pkg{
  padding:10px 22px;
  background:rgba(201,149,42,0.1);
  border:1px solid var(--gold);
  color:var(--gold);
  border-radius:6px;
  font-size:12px;
  font-weight:600;
  text-transform:uppercase;
  letter-spacing:.8px;
  text-decoration:none;
  transition:.3s;
}

.btn-pkg:hover{
  background:var(--gold);
  color:#000;
}

/* Format pills */
.pkg-formats{
  display:flex;
  gap:6px;
  margin-bottom:16px;
}

.format-pill{
  padding:4px 10px;
  background:rgba(255,255,255,0.05);
  border:1px solid rgba(255,255,255,0.1);
  border-radius:99px;
  font-size:11px;
  color:var(--muted);
}

/* ============ TESTIMONIALS ============ */
#testimonials{
  background:var(--surface);
  overflow:hidden;
}

.testimonials-header{
  text-align:center;
  margin-bottom:60px;
}

.testimonials-header .section-tag{justify-content:center;}
.testimonials-header .section-tag::before{display:none;}

.rating-stars{
  color:var(--gold);
  font-size:18px;
  letter-spacing:2px;
  margin-bottom:8px;
}

.testi-track-wrap{
  position:relative;
  overflow:hidden;
}

.testi-track-wrap::before,
.testi-track-wrap::after{
  content:'';
  position:absolute;
  top:0;bottom:0;
  width:100px;
  z-index:2;
  pointer-events:none;
}

.testi-track-wrap::before{
  left:0;
  background:linear-gradient(to right, var(--surface), transparent);
}

.testi-track-wrap::after{
  right:0;
  background:linear-gradient(to left, var(--surface), transparent);
}

.testi-track{
  display:flex;
  gap:24px;
  width:max-content;
}

.testi-track.paused{animation-play-state:paused;}

@keyframes scrollLeft{
  0%{transform:translateX(0);}
  100%{transform:translateX(-50%);}
}

.testi-card{
  width:380px;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:18px;
  padding:32px;
  flex-shrink:0;
  transition:border-color .3s;
}

.testi-card:hover{border-color:var(--gold);}

.testi-quote{
  font-size:42px;
  line-height:1;
  color:var(--gold);
  font-family:var(--font-display);
  margin-bottom:12px;
  opacity:0.6;
}

.testi-text{
  font-size:14px;
  color:rgba(240,236,228,0.8);
  line-height:1.8;
  margin-bottom:24px;
  font-style:italic;
}

.testi-footer{
  display:flex;
  align-items:center;
  gap:14px;
}

.testi-avatar{
  width:46px;height:46px;
  border-radius:50%;
  background:var(--gold);
  display:flex;align-items:center;justify-content:center;
  font-weight:700;
  font-size:15px;
  color:#000;
  flex-shrink:0;
}

.testi-name{
  font-weight:600;
  font-size:14px;
  color:var(--white);
}

.testi-meta{
  font-size:12px;
  color:var(--muted);
  margin-top:2px;
}

.testi-flag{font-size:16px;}

/* Second row (slower, reversed) */
.testi-row2{
  margin-top:24px;
}

.testi-row2 .testi-track{
  animation:scrollRight 28s linear infinite;
}

@keyframes scrollRight{
  0%{transform:translateX(-50%);}
  100%{transform:translateX(0);}
}

.testi-row1 .testi-track{
  animation:scrollLeft 24s linear infinite;
}

/* ============ BLOG ============ */
#blog{background:var(--bg);}

.blog-grid{
  display:grid;
  grid-template-columns:2fr 1fr;
  grid-template-rows:auto auto;
  gap:24px;
}

.blog-card{
  position:relative;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:18px;
  overflow:hidden;
  transition:.35s;
}

.blog-card:hover{
  border-color:var(--gold);
  transform:translateY(-6px);
}

.blog-card.featured{
  grid-row:1/3;
}

.blog-img{
  width:100%;
  overflow:hidden;
}

.blog-img img{
  width:100%;
  display:block;
  transition:transform .6s;
}

.blog-card.featured .blog-img img{height:300px;object-fit:cover;}
.blog-card:not(.featured) .blog-img img{height:160px;object-fit:cover;}

.blog-card:hover .blog-img img{transform:scale(1.05);}

.blog-content{padding:24px;}

.blog-cat{
  font-size:10px;
  letter-spacing:2.5px;
  text-transform:uppercase;
  color:var(--gold);
  font-weight:600;
  margin-bottom:10px;
  display:block;
}

.blog-title{
  font-family:var(--font-display);
  color:var(--white);
  margin-bottom:10px;
  line-height:1.3;
}

.blog-card.featured .blog-title{font-size:1.6rem;font-weight:600;}
.blog-card:not(.featured) .blog-title{font-size:1.1rem;font-weight:500;}

.blog-excerpt{
  font-size:13px;
  color:var(--muted);
  line-height:1.7;
  margin-bottom:16px;
}

.blog-meta{
  display:flex;
  align-items:center;
  gap:16px;
  font-size:11px;
  color:var(--muted);
}

.blog-meta span{display:flex;align-items:center;gap:4px;}

/* ============ UPCOMING DATES ============ */
#dates{
  background:var(--surface);
}

.dates-header{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:80px;
  align-items:center;
  margin-bottom:60px;
}

.dates-grid{
  display:flex;
  flex-direction:column;
  gap:0;
}

.date-row{
  display:grid;
  grid-template-columns:120px 1fr auto;
  gap:30px;
  align-items:center;
  padding:28px 0;
  border-bottom:1px solid var(--border);
  transition:.3s;
  cursor:pointer;
}

.date-row:first-child{border-top:1px solid var(--border);}

.date-row:hover{padding-left:12px;}
.date-row:hover .date-num{color:var(--gold);}

.date-num{
  font-family:var(--font-display);
  text-align:center;
}

.date-day{
  font-size:2.8rem;
  font-weight:700;
  color:var(--white);
  line-height:1;
}

.date-month{
  font-size:12px;
  letter-spacing:2px;
  text-transform:uppercase;
  color:var(--muted);
}

.date-info h3{
  font-size:1.1rem;
  font-weight:600;
  color:var(--white);
  margin-bottom:4px;
}

.date-info p{
  font-size:13px;
  color:var(--muted);
}

.date-tags{
  display:flex;
  gap:8px;
}

.date-tag{
  padding:6px 14px;
  background:rgba(201,149,42,0.1);
  border:1px solid var(--border);
  border-radius:99px;
  font-size:11px;
  color:var(--gold);
  font-weight:500;
}

.date-tag.spots{
  background:rgba(232,95,42,0.1);
  color:#e8724a;
  border-color:rgba(232,95,42,0.2);
}

/* ============ CONTACT ============ */
#contact{background:var(--bg);}

.contact-layout{
  display:grid;
  grid-template-columns:1fr 1.5fr;
  gap:60px;
}

.contact-left h3{
  font-family:var(--font-display);
  font-size:2rem;
  font-weight:600;
  color:var(--white);
  margin-bottom:20px;
}

.contact-info-list{
  display:flex;
  flex-direction:column;
  gap:20px;
  margin-top:32px;
}

.ci-item{
  display:flex;
  gap:16px;
  align-items:flex-start;
}

.ci-icon{
  width:42px;height:42px;
  background:rgba(201,149,42,0.1);
  border:1px solid var(--border);
  border-radius:10px;
  display:flex;align-items:center;justify-content:center;
  font-size:18px;
  flex-shrink:0;
}

.ci-text{
  font-size:13px;
  color:var(--muted);
  line-height:1.6;
}

.ci-text strong{
  display:block;
  color:var(--white);
  margin-bottom:2px;
  font-size:14px;
}

.contact-form{
  background:var(--card);
  border:1px solid var(--border);
  border-radius:20px;
  padding:40px;
}

.form-field{margin-bottom:20px;}

.form-field label{
  display:block;
  font-size:11px;
  letter-spacing:2px;
  text-transform:uppercase;
  color:var(--gold);
  margin-bottom:8px;
  font-weight:600;
}

.form-field input,
.form-field textarea,
.form-field select{
  width:100%;
  padding:14px 16px;
  background:rgba(255,255,255,0.04);
  border:1px solid rgba(255,255,255,0.08);
  border-radius:8px;
  color:var(--text);
  font-family:var(--font-body);
  font-size:14px;
  outline:none;
  transition:.3s;
}

.form-field input:focus,
.form-field textarea:focus,
.form-field select:focus{
  border-color:var(--gold);
  background:rgba(201,149,42,0.04);
}

.form-field select option{background:var(--card);}

.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;}

.btn-send{
  width:100%;
  padding:16px;
  background:var(--gold);
  color:#000;
  border:none;
  border-radius:8px;
  font-family:var(--font-body);
  font-size:13px;
  font-weight:700;
  letter-spacing:1.5px;
  text-transform:uppercase;
  cursor:pointer;
  transition:.35s;
}

.btn-send:hover{
  background:var(--gold-light);
  transform:translateY(-3px);
  box-shadow:0 12px 30px rgba(201,149,42,0.4);
}

/* ============ FOOTER ============ */
footer{
  background:#040810;
  border-top:1px solid var(--border);
  padding:80px 0 0;
}

.footer-top{
  display:grid;
  grid-template-columns:2fr 1fr 1fr 1.8fr;
  gap:50px;
  margin-bottom:60px;
}

.footer-brand .logo-top{font-size:1.7rem;}
.footer-brand .logo-sub{margin-bottom:0;}

.footer-tagline{
  font-size:14px;
  color:var(--muted);
  line-height:1.8;
  margin:20px 0 24px;
  max-width:320px;
}

.footer-socials{
  display:flex;
  gap:12px;
}

.social-btn{
  width:38px;height:38px;
  background:rgba(255,255,255,0.04);
  border:1px solid rgba(255,255,255,0.08);
  border-radius:8px;
  display:flex;align-items:center;justify-content:center;
  color:var(--muted);
  text-decoration:none;
  font-size:13px;
  font-weight:600;
  transition:.3s;
}

.social-btn:hover{
  background:var(--gold);
  color:#000;
  border-color:var(--gold);
}

.footer-col h4{
  font-size:11px;
  letter-spacing:3px;
  text-transform:uppercase;
  color:var(--gold);
  font-weight:600;
  margin-bottom:22px;
}

.footer-col ul{list-style:none;}
.footer-col ul li{margin-bottom:12px;}
.footer-col ul a{
  color:var(--muted);
  text-decoration:none;
  font-size:14px;
  transition:color .3s;
}

.footer-col ul a:hover{color:var(--gold);padding-left:6px;}

.footer-newsletter h4{
  font-size:11px;
  letter-spacing:3px;
  text-transform:uppercase;
  color:var(--gold);
  font-weight:600;
  margin-bottom:12px;
}

.footer-newsletter p{
  font-size:13px;
  color:var(--muted);
  line-height:1.7;
  margin-bottom:20px;
}

.nl-row{
  display:flex;
  gap:0;
}

.nl-row input{
  flex:1;
  padding:12px 16px;
  background:rgba(255,255,255,0.04);
  border:1px solid rgba(255,255,255,0.08);
  border-right:none;
  border-radius:8px 0 0 8px;
  color:var(--text);
  font-family:var(--font-body);
  font-size:13px;
  outline:none;
}

.nl-row button{
  padding:12px 20px;
  background:var(--gold);
  color:#000;
  border:none;
  border-radius:0 8px 8px 0;
  font-weight:700;
  font-size:12px;
  cursor:pointer;
  transition:.3s;
}

.nl-row button:hover{background:var(--gold-light);}

.footer-bottom{
  border-top:1px solid rgba(255,255,255,0.06);
  padding:24px 0;
  display:flex;
  justify-content:space-between;
  align-items:center;
  font-size:13px;
  color:var(--muted);
}

.footer-cert{
  display:flex;
  gap:20px;
  align-items:center;
}

.cert-badge{
  padding:5px 12px;
  border:1px solid rgba(255,255,255,0.1);
  border-radius:99px;
  font-size:11px;
  color:var(--muted);
}

/* ============ ANIMATIONS ============ */
@keyframes fadeUp{
  from{opacity:0;transform:translateY(30px);}
  to{opacity:1;transform:translateY(0);}
}

.reveal{
  opacity:0;
  transform:translateY(40px);
  transition:opacity .7s ease, transform .7s ease;
}

.reveal.visible{
  opacity:1;
  transform:translateY(0);
}

/* ============ RESPONSIVE ============ */
@media(max-width:1024px){
  .package-grid{grid-template-columns:1fr 1fr;}
  .about-layout{grid-template-columns:1fr;gap:50px;}
  .about-image-stack{height:380px;}
  .stats-inner{grid-template-columns:repeat(2,1fr);}
  .footer-top{grid-template-columns:1fr 1fr;}
  .dates-header{grid-template-columns:1fr;}
}

@media(max-width:768px){
  .nav-links{display:none;}
  .hero h1{font-size:2.8rem;}
  .package-grid{grid-template-columns:1fr;}
  .blog-grid{grid-template-columns:1fr;}
  .blog-card.featured{grid-row:auto;}
  .contact-layout{grid-template-columns:1fr;}
  .date-row{grid-template-columns:80px 1fr;gap:16px;}
  .date-tags{display:none;}
  .footer-top{grid-template-columns:1fr;}
  .reg-panel{padding:40px 24px;}
}
</style>
</head>
<body>

<!-- ============ REGISTRATION PANEL ============ -->
<div class="reg-overlay" id="regOverlay" onclick="closeReg()"></div>

<div class="reg-panel" id="regPanel">
  <button class="reg-close" onclick="closeReg()">✕</button>
  <h2>Reserve Your<br><em style="color:var(--gold);font-style:italic;">Adventure</em></h2>
  <p class="reg-sub">Join the world's most extraordinary running tours through the Himalayas. Complete the form and our team will craft your perfect itinerary.</p>
  <div class="reg-divider"></div>

  <form id="regForm">
    <div class="reg-row">
      <div class="reg-field">
        <label>First Name</label>
        <input type="text" name="firstName" placeholder="John">
      </div>
      <div class="reg-field">
        <label>Last Name</label>
        <input type="text" name="lastName" placeholder="Doe">
      </div>
    </div>

    <div class="reg-field">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="john@example.com">
    </div>

    <div class="reg-field">
      <label>Phone / WhatsApp</label>
      <input type="tel" name="phone" placeholder="+977 9841 603 858">
    </div>

    <div class="reg-field">
      <label>Choose Package</label>
      <select name="package">
        <option value="">— Select a tour —</option>
        <option>Annapurna Base Camp Trek (14 Days)</option>
        <option>Everest Three Passes Challenge (18 Days)</option>
        <option>Kathmandu Ring Road Run (3 Days)</option>
        <option>Manaslu Circuit Trek (16 Days)</option>
        <option>Everest Marathon (Race Day)</option>
        <option>Annapurna Trail Run (Race Day)</option>
      </select>
    </div>

    <div class="reg-row">
      <div class="reg-field">
        <label>Preferred Date</label>
        <input type="date" name="date">
      </div>
      <div class="reg-field">
        <label>Group Size</label>
        <select name="groupSize">
          <option>Solo</option>
          <option>2 People</option>
          <option>3–5 People</option>
          <option>6–10 People</option>
          <option>10+ People</option>
        </select>
      </div>
    </div>

    <div class="reg-field">
      <label>Special Requirements</label>
      <textarea name="notes" rows="3" placeholder="Dietary needs, fitness level, questions..."></textarea>
    </div>

    <button type="submit" class="btn-submit-reg">Submit Registration →</button>
    <p class="reg-note">🔒 Your data is secure. We'll respond within 24 hours.</p>
  </form>
</div>

<!-- ============ HEADER ============ -->
<header id="mainHeader">
  <div class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-left">
        <span>📞 Viber</span>
        <span>💬 WhatsApp</span>
      </div>
      <div class="topbar-right">+977 9841 603 858</div>
    </div>
  </div>

  <div class="container">
    <nav>
      <div class="logo">
        <img src="images/logo.png" alt="Logo">
        <div class="logo-text">
          <span class="logo-top">Nepal</span>
          <span class="logo-sub">Running Tours</span>
        </div>
      </div>

      <ul class="nav-links">
        <li class="dropdown">
          <a href="#about">About</a>
          <ul class="dropdown-menu">
            <li><a href="#about">About Us</a></li>
            <li><a href="#about">Our Team</a></li>
            <li><a href="#testimonials">Reviews</a></li>
          </ul>
        </li>
        <li><a href="#packages">Packages</a></li>
        <li><a href="#blog">Blog</a></li>
        <li><a href="#dates">Upcoming Dates</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>

      <div class="nav-register">
        <button class="btn-register" onclick="openReg()">
          <span>Register Now</span>
        </button>
      </div>
    </nav>
  </div>
</header>

<!-- ============ HERO ============ -->
<section class="hero">
  <div class="slide active" style="background-image:url('images/hero1.jpeg');"></div>
  <div class="slide" style="background-image:url('images/hero2.jpeg');"></div>
  <div class="slide" style="background-image:url('images/hero3.jpeg');"></div>
  <div class="slide" style="background-image:url('images/hero4.jpeg');"></div>

  <div class="hero-overlay"></div>

  <div class="container">
    <div class="hero-content">
      <h1>Run <em>Beyond</em> The<br>World's Edge</h1>
      <p>Professional running tours and trekking expeditions through Nepal's most extraordinary trails — from Everest base camps to Annapurna circuits.</p>
      <div class="hero-actions">
        <a href="#packages" class="btn-primary">Explore Packages</a>
        <a href="#about" class="btn-ghost">
          Our Story
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      </div>
    </div>
  </div>

  <div class="slide-indicators" id="indicators">
    <div class="indicator active" onclick="goToSlide(0)"></div>
    <div class="indicator" onclick="goToSlide(1)"></div>
    <div class="indicator" onclick="goToSlide(2)"></div>
    <div class="indicator" onclick="goToSlide(3)"></div>
  </div>

  <div class="scroll-hint">
    <div class="scroll-line"></div>
    Scroll
  </div>
</section>

<!-- ============ ABOUT ============ -->
<section id="about">
  <div class="container">
    <div class="about-layout">
      <div class="about-image-stack reveal">
        <div class="about-img-main"></div>
        <div class="about-img-accent"></div>
        <div class="about-badge">
        </div>
      </div>

      <div class="about-right reveal">
        <div class="section-tag">Who We Are</div>
        <h2 class="section-title">Nepal's Finest<br><em>Adventure</em> Guides</h2>
        <p class="section-sub">We are born and raised in the Himalayas — professional guides, elite trail runners, and passionate storytellers who transform your journey into a life-defining adventure.</p>

        <div class="about-features">
          <div class="feature-card">
            <div class="feature-icon">🏔️</div>
            <h4>Expert Local Guides</h4>
            <p>Certified guides with 10+ years navigating Nepal's most demanding terrain.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">🛡️</div>
            <h4>Safety First</h4>
            <p>Wilderness First Responder certified team with full emergency protocols.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">🌿</div>
            <h4>Eco-Responsible</h4>
            <p>Leave No Trace practices and local community support on every expedition.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">🎒</div>
            <h4>Full Logistics</h4>
            <p>Permits, accommodation, porter service, and gear — all arranged for you.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ PACKAGES ============ -->
<section id="packages">
  <div class="container">
    <div class="packages-header">
      <div>
        <div class="section-tag">Our Expeditions</div>
        <h2 class="section-title">Choose Your<br><em>Challenge</em></h2>
      </div>
      <p style="max-width:340px;color:var(--muted);font-size:14px;line-height:1.8;">From technical high-altitude marathons to cultural trail runs — every package is crafted by people who live and breathe these mountains.</p>
    </div>

    <div class="package-grid">

      <!-- Card 1 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero7.jpeg" alt="Annapurna Base Camp">
          <span class="pkg-difficulty diff-moderate">Moderate</span>
          <span class="pkg-format-tag">🧭 Group & Solo</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Annapurna Region, Gandaki</div>
          <h3 class="pkg-title">Annapurna Base Camp Trek</h3>
          <p class="pkg-description">Through rhododendron forests and Gurung villages to the Annapurna Sanctuary at 4,130m — a journey of raw beauty.</p>
          <div class="pkg-formats">
            <span class="format-pill">👥 Group</span>
            <span class="format-pill">🧍 Solo</span>
            <span class="format-pill">🏃 Trail Run Option</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">110km</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">14 Days</span>
              <span class="spec-key">Duration</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">4,130m</span>
              <span class="spec-key">Max Elevation</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">From</span>
              <span class="pkg-price-val"></span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Card 2 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero8.jpeg" alt="Everest Three Passes">
          <span class="pkg-difficulty diff-extreme">Extreme</span>
          <span class="pkg-format-tag">🧭 Group Only</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Khumbu Region, Sagarmatha</div>
          <h3 class="pkg-title">Everest Three Passes</h3>
          <p class="pkg-description">Cross Kongma La, Cho La, and Renjo La — the ultimate Everest region loop with views that stop time completely.</p>
          <div class="pkg-formats">
            <span class="format-pill">👥 Group (6–12)</span>
            <span class="format-pill">📈 High Altitude</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">160km</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">18 Days</span>
              <span class="spec-key">Duration</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">5,535m</span>
              <span class="spec-key">Max Elevation</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">From</span>
              <span class="pkg-price-val"></span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Card 3 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero16.jpeg" alt="Kathmandu Run">
          <span class="pkg-difficulty diff-moderate">Easy–Moderate</span>
          <span class="pkg-format-tag">🧭 Solo & Group</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Kathmandu Valley, Bagmati</div>
          <h3 class="pkg-title">Kathmandu Ring Road Run</h3>
          <p class="pkg-description">Discover temples, ancient courtyards, and local culture on a scenic urban-to-trail run encircling the valley.</p>
          <div class="pkg-formats">
            <span class="format-pill">🧍 Solo</span>
            <span class="format-pill">👥 Group</span>
            <span class="format-pill">🏙️ Urban Trail</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">72km</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">3 Days</span>
              <span class="spec-key">Duration</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">2,200m</span>
              <span class="spec-key">Max Elevation</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">From</span>
              <span class="pkg-price-val"></span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Card 4 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero10.jpeg" alt="Manaslu Circuit">
          <span class="pkg-difficulty diff-hard">Hard</span>
          <span class="pkg-format-tag">🧭 Small Groups</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Manaslu Region, Gorkha</div>
          <h3 class="pkg-title">Manaslu Circuit Trek</h3>
          <p class="pkg-description">Nepal's most dramatic lesser-trekked circuit. Isolated valleys, dramatic Larke La pass, and zero tourist crowds.</p>
          <div class="pkg-formats">
            <span class="format-pill">👥 Small Group (4–8)</span>
            <span class="format-pill">🏔️ Remote</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">177km</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">16 Days</span>
              <span class="spec-key">Duration</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">5,160m</span>
              <span class="spec-key">Max Elevation</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">From</span>
              <span class="pkg-price-val"></span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Book Now</a>
          </div>
        </div>
      </div>

      <!-- Card 5 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero11.jpeg" alt="Everest Marathon">
          <span class="pkg-difficulty diff-extreme">Race</span>
          <span class="pkg-format-tag">🏁 Competitive</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Khumbu, 5,364m Start</div>
          <h3 class="pkg-title">Everest Marathon Race</h3>
          <p class="pkg-description">The world's highest marathon. Start at Gorakshep and run to Namche Bazaar — a bucket-list race on the roof of the world.</p>
          <div class="pkg-formats">
            <span class="format-pill">🏅 Competitive</span>
            <span class="format-pill">🏃 Full Marathon</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">42.2km</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">Race Day</span>
              <span class="spec-key">Format</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">5,364m</span>
              <span class="spec-key">Start Point</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">From</span>
              <span class="pkg-price-val"></span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Register</a>
          </div>
        </div>
      </div>

      <!-- Card 6 -->
      <div class="package-card reveal">
        <div class="pkg-image">
          <img src="images/hero12.jpeg" alt="Custom Expedition">
          <span class="pkg-difficulty diff-moderate">Custom</span>
          <span class="pkg-format-tag">🧭 Any Format</span>
        </div>
        <div class="pkg-body">
          <div class="pkg-destination">Nepal — Your Route</div>
          <h3 class="pkg-title">Custom Private Expedition</h3>
          <p class="pkg-description">Design your own Himalayan adventure. Dates, route, difficulty, and format — completely tailored to your vision.</p>
          <div class="pkg-formats">
            <span class="format-pill">🧍 Solo</span>
            <span class="format-pill">👥 Private Group</span>
          </div>
          <div class="pkg-specs">
            <div class="spec-item">
              <span class="spec-val">Any</span>
              <span class="spec-key">Distance</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">Flexible</span>
              <span class="spec-key">Duration</span>
            </div>
            <div class="spec-item">
              <span class="spec-val">Custom</span>
              <span class="spec-key">Elevation</span>
            </div>
          </div>
          <div class="pkg-footer">
            <div class="pkg-price">
              <span class="pkg-price-from">Price</span>
              <span class="pkg-price-val">On Request</span>
            </div>
            <a href="#" class="btn-pkg" onclick="openReg(); return false;">Enquire</a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ============ TESTIMONIALS ============ -->
<section id="testimonials">
  <div class="container">
    <div class="testimonials-header reveal">
      <div class="section-tag">Testimonials</div>
      <h2 class="section-title">Voices From The<br><em>Trail</em></h2>
      <p class="section-sub" style="margin:0 auto;">Thousands of runners and trekkers have trusted us with their Himalayan dreams. Here's what they said.</p>
    </div>
  </div>

  <!-- Row 1 -->
  <div class="testi-track-wrap testi-row1">
    <div class="testi-track" id="row1">
      <!-- Cards x2 for seamless loop -->
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Everest Three Passes was the hardest and most beautiful thing I've ever done. The guides knew every stone, every shortcut, every story. Absolutely world-class.</p><div class="testi-footer"><div class="testi-avatar">MR</div><div><div class="testi-name">Marco Rossi <span class="testi-flag">🇮🇹</span></div><div class="testi-meta">Everest Three Passes • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">Running into Annapurna Sanctuary was a spiritual experience. The team handled everything perfectly — I just had to run and be amazed. Already booked again for next year.</p><div class="testi-footer"><div class="testi-avatar" style="background:#e8724a;">SJ</div><div><div class="testi-name">Sarah Jensen <span class="testi-flag">🇩🇰</span></div><div class="testi-meta">Annapurna Base Camp • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Everest Marathon is the pinnacle of my running career. Crossing the finish line in Namche after starting at 5,364m brought tears to my eyes. Life-changing.</p><div class="testi-footer"><div class="testi-avatar" style="background:#4a8fc1;">TK</div><div><div class="testi-name">Thomas Keller <span class="testi-flag">🇩🇪</span></div><div class="testi-meta">Everest Marathon • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I came as a solo traveler and left with lifelong friends. The Manaslu Circuit is criminally underrated. Our guide Pasang was phenomenal — knowledgeable, patient and hilarious.</p><div class="testi-footer"><div class="testi-avatar" style="background:#6b4fa0;">AC</div><div><div class="testi-name">Amelia Chen <span class="testi-flag">🇺🇸</span></div><div class="testi-meta">Manaslu Circuit • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I'm not an expert runner but they made me feel completely capable. The private expedition option let us move at our own pace. Nepal through their eyes is pure magic.</p><div class="testi-footer"><div class="testi-avatar" style="background:#2a9d8f;">LP</div><div><div class="testi-name">Lena Petrov <span class="testi-flag">🇸🇪</span></div><div class="testi-meta">Custom Expedition • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <!-- Duplicate for loop -->
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Everest Three Passes was the hardest and most beautiful thing I've ever done. The guides knew every stone, every shortcut, every story. Absolutely world-class.</p><div class="testi-footer"><div class="testi-avatar">MR</div><div><div class="testi-name">Marco Rossi <span class="testi-flag">🇮🇹</span></div><div class="testi-meta">Everest Three Passes • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">Running into Annapurna Sanctuary was a spiritual experience. The team handled everything perfectly — I just had to run and be amazed. Already booked again for next year.</p><div class="testi-footer"><div class="testi-avatar" style="background:#e8724a;">SJ</div><div><div class="testi-name">Sarah Jensen <span class="testi-flag">🇩🇰</span></div><div class="testi-meta">Annapurna Base Camp • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Everest Marathon is the pinnacle of my running career. Crossing the finish line in Namche after starting at 5,364m brought tears to my eyes. Life-changing.</p><div class="testi-footer"><div class="testi-avatar" style="background:#4a8fc1;">TK</div><div><div class="testi-name">Thomas Keller <span class="testi-flag">🇩🇪</span></div><div class="testi-meta">Everest Marathon • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I came as a solo traveler and left with lifelong friends. The Manaslu Circuit is criminally underrated. Our guide Pasang was phenomenal — knowledgeable, patient and hilarious.</p><div class="testi-footer"><div class="testi-avatar" style="background:#6b4fa0;">AC</div><div><div class="testi-name">Amelia Chen <span class="testi-flag">🇺🇸</span></div><div class="testi-meta">Manaslu Circuit • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I'm not an expert runner but they made me feel completely capable. The private expedition option let us move at our own pace. Nepal through their eyes is pure magic.</p><div class="testi-footer"><div class="testi-avatar" style="background:#2a9d8f;">LP</div><div><div class="testi-name">Lena Petrov <span class="testi-flag">🇸🇪</span></div><div class="testi-meta">Custom Expedition • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
    </div>
  </div>

  <!-- Row 2 (reversed) -->
  <div class="testi-track-wrap testi-row2">
    <div class="testi-track">
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Kathmandu Ring Road Run surprised me completely. I expected a city jog — I got Pashupatinath, Boudhanath, valley panoramas and the most delicious dal bhat stops. Incredible.</p><div class="testi-footer"><div class="testi-avatar" style="background:#d4a017;">OB</div><div><div class="testi-name">Olivia Brown <span class="testi-flag">🇬🇧</span></div><div class="testi-meta">Kathmandu Ring Road • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">We organized a corporate group of 12 for the Annapurna trek. RunningTours Nepal managed every single detail flawlessly. Team bonding at its finest — highly recommended.</p><div class="testi-footer"><div class="testi-avatar" style="background:#c0392b;">JM</div><div><div class="testi-name">James Mitchell <span class="testi-flag">🇦🇺</span></div><div class="testi-meta">Group Expedition • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">As an ultra-runner I've done many trail races globally. The Everest Marathon course is unlike anything else on earth. The organization, safety protocols and guide team were immaculate.</p><div class="testi-footer"><div class="testi-avatar" style="background:#1abc9c;">YS</div><div><div class="testi-name">Yuki Sato <span class="testi-flag">🇯🇵</span></div><div class="testi-meta">Everest Marathon • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">My guide was a fountain of knowledge about Sherpa culture, medicinal plants, and mountain lore. The trek was enriching far beyond just the physical challenge.</p><div class="testi-footer"><div class="testi-avatar" style="background:#8e44ad;">NF</div><div><div class="testi-name">Nina Fischer <span class="testi-flag">🇨🇭</span></div><div class="testi-meta">Manaslu Circuit • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I proposed to my partner at Annapurna Base Camp thanks to RunningTours Nepal who secretly coordinated everything. The most magical moment of my life — they made it perfect.</p><div class="testi-footer"><div class="testi-avatar" style="background:#e74c3c;">RA</div><div><div class="testi-name">Raj Agarwal <span class="testi-flag">🇮🇳</span></div><div class="testi-meta">Custom Expedition • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <!-- Duplicate -->
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">The Kathmandu Ring Road Run surprised me completely. I expected a city jog — I got Pashupatinath, Boudhanath, valley panoramas and the most delicious dal bhat stops. Incredible.</p><div class="testi-footer"><div class="testi-avatar" style="background:#d4a017;">OB</div><div><div class="testi-name">Olivia Brown <span class="testi-flag">🇬🇧</span></div><div class="testi-meta">Kathmandu Ring Road • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">We organized a corporate group of 12 for the Annapurna trek. RunningTours Nepal managed every single detail flawlessly. Team bonding at its finest — highly recommended.</p><div class="testi-footer"><div class="testi-avatar" style="background:#c0392b;">JM</div><div><div class="testi-name">James Mitchell <span class="testi-flag">🇦🇺</span></div><div class="testi-meta">Group Expedition • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">As an ultra-runner I've done many trail races globally. The Everest Marathon course is unlike anything else on earth. The organization, safety protocols and guide team were immaculate.</p><div class="testi-footer"><div class="testi-avatar" style="background:#1abc9c;">YS</div><div><div class="testi-name">Yuki Sato <span class="testi-flag">🇯🇵</span></div><div class="testi-meta">Everest Marathon • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">My guide was a fountain of knowledge about Sherpa culture, medicinal plants, and mountain lore. The trek was enriching far beyond just the physical challenge.</p><div class="testi-footer"><div class="testi-avatar" style="background:#8e44ad;">NF</div><div><div class="testi-name">Nina Fischer <span class="testi-flag">🇨🇭</span></div><div class="testi-meta">Manaslu Circuit • 2024</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
      <div class="testi-card"><div class="testi-quote">"</div><p class="testi-text">I proposed to my partner at Annapurna Base Camp thanks to RunningTours Nepal who secretly coordinated everything. The most magical moment of my life — they made it perfect.</p><div class="testi-footer"><div class="testi-avatar" style="background:#e74c3c;">RA</div><div><div class="testi-name">Raj Agarwal <span class="testi-flag">🇮🇳</span></div><div class="testi-meta">Custom Expedition • 2025</div></div><div class="rating-stars" style="margin:0;font-size:13px;">★★★★★</div></div></div>
    </div>
  </div>
</section>

<!-- ============ BLOG ============ -->
<section id="blog">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:60px;">
      <div>
        <div class="section-tag">Latest Stories</div>
        <h2 class="section-title">From The <em>Trail</em></h2>
      </div>
      <a href="#" class="btn-ghost" style="font-size:12px;">All Articles →</a>
    </div>

    <div class="blog-grid reveal">
      <div class="blog-card featured">
        <div class="blog-img">
          <img src="images/hero13.jpeg" alt="Trekking Season">
        </div>
        <div class="blog-content">
          <span class="blog-cat">Planning</span>
          <h3 class="blog-title">The Complete Guide to Nepal's Best Trekking Seasons — When to Go and Why</h3>
          <p class="blog-excerpt">Spring and autumn are the golden windows for trekking in Nepal — but each season has its own magic. Here's everything you need to plan your perfect Himalayan timing.</p>
          <div class="blog-meta">
            <span>📅 Mar 12, 2026</span>
            <span>⏱ 8 min read</span>
          </div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-img">
          <img src="images/hero14.jpeg" alt="High Altitude Training">
        </div>
        <div class="blog-content">
          <span class="blog-cat">Training</span>
          <h3 class="blog-title">Training For High Altitude Running — A Practical 12-Week Plan</h3>
          <p class="blog-excerpt">Altitude training isn't just about fitness. It's about acclimatization strategy, nutrition, and mental readiness.</p>
          <div class="blog-meta">
            <span>📅 Feb 28, 2026</span>
            <span>⏱ 6 min read</span>
          </div>
        </div>
      </div>

      <div class="blog-card">
        <div class="blog-img">
          <img src="images/hero15.jpeg" alt="Kathmandu Trails">
        </div>
        <div class="blog-content">
          <span class="blog-cat">Destinations</span>
          <h3 class="blog-title">7 Hidden Running Trails In Kathmandu Valley That Locals Love</h3>
          <p class="blog-excerpt">Skip the main roads. These secret trails wind through forests, stupas, and ridge lines with views that will ruin you for treadmills forever.</p>
          <div class="blog-meta">
            <span>📅 Jan 15, 2026</span>
            <span>⏱ 5 min read</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ UPCOMING DATES ============ -->
<section id="dates">
  <div class="container">
    <div class="dates-header">
      <div>
        <div class="section-tag">Calendar</div>
        <h2 class="section-title">Upcoming <em>Departures</em></h2>
      </div>
      <p style="color:var(--muted);font-size:14px;line-height:1.8;max-width:400px;">Spaces are limited on every expedition. Our groups are kept intentionally small to ensure the highest guide-to-trekker ratio and the best possible experience.</p>
    </div>

    <div class="dates-grid reveal">
      <div class="date-row">
        <div class="date-num">
          <div class="date-day">12</div>
          <div class="date-month">Jun 2026</div>
        </div>
        <div class="date-info">
          <h3>Everest Marathon Race Day</h3>
          <p>Gorakshep to Namche Bazaar · 42.2km · High Altitude Competitive</p>
        </div>
        <div class="date-tags">
          <span class="date-tag">Race Day</span>
          <span class="date-tag spots">4 Spots Left</span>
        </div>
      </div>

      <div class="date-row">
        <div class="date-num">
          <div class="date-day">18</div>
          <div class="date-month">Jul 2026</div>
        </div>
        <div class="date-info">
          <h3>Annapurna Trail Run</h3>
          <p>Annapurna Circuit · 110km · 14 Days · Group</p>
        </div>
        <div class="date-tags">
          <span class="date-tag">Trail Run</span>
          <span class="date-tag spots">6 Spots Left</span>
        </div>
      </div>

      <div class="date-row">
        <div class="date-num">
          <div class="date-day">25</div>
          <div class="date-month">Aug 2026</div>
        </div>
        <div class="date-info">
          <h3>Manaslu Circuit Trek</h3>
          <p>Gorkha to Arughat · 177km · 16 Days · Small Group</p>
        </div>
        <div class="date-tags">
          <span class="date-tag">Trekking</span>
          <span class="date-tag">8 Spots</span>
        </div>
      </div>

      <div class="date-row">
        <div class="date-num">
          <div class="date-day">14</div>
          <div class="date-month">Sep 2026</div>
        </div>
        <div class="date-info">
          <h3>Everest Three Passes Challenge</h3>
          <p>Khumbu Valley · 160km · 18 Days · Group</p>
        </div>
        <div class="date-tags">
          <span class="date-tag">Trekking</span>
          <span class="date-tag">10 Spots</span>
        </div>
      </div>

      <div class="date-row">
        <div class="date-num">
          <div class="date-day">08</div>
          <div class="date-month">Oct 2026</div>
        </div>
        <div class="date-info">
          <h3>Annapurna Base Camp — Private</h3>
          <p>Private Group Departure · Any Size · Fully Customisable</p>
        </div>
        <div class="date-tags">
          <span class="date-tag">Private</span>
          <span class="date-tag">Open</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ CONTACT ============ -->
<section id="contact">
  <div class="container">
    <div class="contact-layout">
      <div class="reveal">
        <div class="section-tag">Get In Touch</div>
        <h3 class="contact-left" style="font-family:var(--font-display);font-size:2rem;font-weight:600;color:var(--white);margin-bottom:16px;">Let's Plan Your<br><em style="color:var(--gold);font-style:italic;">Himalayan Journey</em></h3>
        <p style="color:var(--muted);font-size:14px;line-height:1.8;margin-bottom:10px;">Whether you're a first-time trekker or a seasoned ultra-runner, our team is here to craft the perfect Nepal adventure for you.</p>

        <div class="contact-info-list">
          <div class="ci-item">
            <div class="ci-icon">📧</div>
            <div class="ci-text"><strong>Email</strong>info@runningtoursnepal.com</div>
          </div>
          <div class="ci-item">
            <div class="ci-icon">📞</div>
            <div class="ci-text"><strong>Phone & WhatsApp</strong>+977 9841 603 858</div>
          </div>
          <div class="ci-item">
            <div class="ci-icon">📍</div>
            <div class="ci-text"><strong>Based In</strong>Thamel, Kathmandu, Nepal</div>
          </div>
          <div class="ci-item">
            <div class="ci-icon">🕐</div>
            <div class="ci-text"><strong>Office Hours</strong>Mon–Sat, 8:00am – 8:00pm NST</div>
          </div>
        </div>
      </div>

      <div class="contact-form reveal">
        <form id="contactForm">
          <div class="form-row">
            <div class="form-field">
              <label>First Name</label>
              <input type="text" name="firstName" placeholder="Your name">
            </div>
            <div class="form-field">
              <label>Last Name</label>
              <input type="text" name="lastName" placeholder="Last name">
            </div>
          </div>
          <div class="form-field">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="your@email.com">
          </div>
          <div class="form-field">
            <label>Package of Interest</label>
            <select name="package">
              <option value="">— Choose a package —</option>
              <option>Annapurna Base Camp Trek</option>
              <option>Everest Three Passes</option>
              <option>Kathmandu Ring Road Run</option>
              <option>Manaslu Circuit Trek</option>
              <option>Everest Marathon</option>
              <option>Custom Expedition</option>
            </select>
          </div>
          <div class="form-field">
            <label>Your Message</label>
            <textarea name="message" rows="5" placeholder="Tell us about your dream adventure, preferred dates, group size..."></textarea>
          </div>
          <button type="submit" class="btn-send">Send Message →</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer>
  <div class="container">
    <div class="footer-top">
      <div class="footer-brand">
        <div class="logo">
          <span class="logo-top">RunningTours</span>
          <span class="logo-sub">Nepal</span>
        </div>
        <p class="footer-tagline">Elite Himalayan running tours and trekking expeditions for adventurers who want more than a typical trip. Born in the mountains, running in the clouds.</p>
        <div class="footer-socials">
          <a href="#" class="social-btn">IG</a>
          <a href="#" class="social-btn">FB</a>
          <a href="#" class="social-btn">YT</a>
          <a href="#" class="social-btn">TW</a>
        </div>
      </div>

      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="#about">About Us</a></li>
          <li><a href="#packages">All Packages</a></li>
          <li><a href="#testimonials">Reviews</a></li>
          <li><a href="#dates">Upcoming Dates</a></li>
          <li><a href="#blog">Travel Blog</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Packages</h4>
        <ul>
          <li><a href="#packages">Annapurna Base Camp</a></li>
          <li><a href="#packages">Everest Three Passes</a></li>
          <li><a href="#packages">Everest Marathon</a></li>
          <li><a href="#packages">Manaslu Circuit</a></li>
          <li><a href="#packages">Kathmandu Run</a></li>
          <li><a href="#packages">Private Expedition</a></li>
        </ul>
      </div>

      <div class="footer-newsletter">
        <h4>Newsletter</h4>
        <p>Get exclusive departure dates, trail tips, and adventure stories straight to your inbox.</p>
        <div class="nl-row">
          <input type="email" placeholder="your@email.com">
          <button>→</button>
        </div>
        <p style="font-size:11px;color:var(--muted);margin-top:10px;">No spam. Unsubscribe anytime.</p>
      </div>
    </div>

    <div class="footer-bottom">
      <p>© 2026 RunningTours Nepal. All rights reserved.
      </p>
      <p>
        Designed and developed by Suraj Basnet. </P>

      <div class="footer-cert">
        <span class="cert-badge">🏔 TAAN Member</span>
        <span class="cert-badge">✓ NTB Registered</span>
        <span class="cert-badge">🛡 Insured</span>
      </div>
    </div>
  </div>
</footer>

<script>
// ---- HERO SLIDER ----
const slides = document.querySelectorAll('.slide');
const indicators = document.querySelectorAll('.indicator');
let currentSlide = 0;
let slideInterval;

function goToSlide(n) {
  slides[currentSlide].classList.remove('active');
  indicators[currentSlide].classList.remove('active');
  currentSlide = n;
  slides[currentSlide].classList.add('active');
  indicators[currentSlide].classList.add('active');
}

function nextSlide() {
  goToSlide((currentSlide + 1) % slides.length);
}

slideInterval = setInterval(nextSlide, 5000);

// ---- HEADER SCROLL ----
const header = document.getElementById('mainHeader');
window.addEventListener('scroll', () => {
  header.classList.toggle('scrolled', window.scrollY > 60);
});

// ---- REGISTRATION PANEL ----
function openReg() {
  document.getElementById('regOverlay').classList.add('open');
  document.getElementById('regPanel').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeReg() {
  document.getElementById('regOverlay').classList.remove('open');
  document.getElementById('regPanel').classList.remove('open');
  document.body.style.overflow = '';
}

// Submit registration to public API (JSON)
document.getElementById('regForm')?.addEventListener('submit', async e => {
  e.preventDefault();
  const form = e.target;
  const data = new FormData(form);
  const payload = {
    first_name: (data.get('firstName') || '').toString().trim(),
    last_name:  (data.get('lastName')  || '').toString().trim(),
    email:     (data.get('email')     || '').toString().trim(),
    phone:     (data.get('phone')     || '').toString().trim(),
    package_name:   (data.get('package')   || '').toString().trim(),
    preferred_date:      (data.get('date')      || '').toString().trim(),
    group_size: (data.get('groupSize') || '').toString().trim(),
    special_requirements:     (data.get('notes')     || '').toString().trim(),
  };

  // Basic client-side validation
  if (!payload.first_name || !payload.email || !payload.phone || !payload.package_name) {
    alert('Please fill the required fields (name, email, phone, package).');
    return;
  }

  const submitBtn = form.querySelector('button[type=submit]');
  submitBtn.disabled = true;
  submitBtn.textContent = 'Submitting…';

  try {
    const res = await fetch('<?= PROJECT_URL ?>/register_process.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      credentials: 'include',
    });

    const json = await res.json().catch(() => ({}));

    if (res.ok && json.success) {
      closeReg();
      alert(json.message || 'Thank you! Your registration has been received.');
      form.reset();
    } else {
      alert(json.message || 'Submission failed. Please try again.');
    }
  } catch (err) {
    console.error(err);
    alert('Network error. Please try again later.');
  } finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Submit Registration →';
  }
});

// ---- CONTACT FORM AJAX ----
document.getElementById('contactForm')?.addEventListener('submit', async e => {
  e.preventDefault();
  const form = e.target;
  const data = new FormData(form);
  const payload = {
    first_name: (data.get('firstName') || '').toString().trim(),
    last_name: (data.get('lastName') || '').toString().trim(),
    email: (data.get('email') || '').toString().trim(),
    package_interest: (data.get('package') || '').toString().trim(),
    message: (data.get('message') || data.get('notes') || '').toString().trim(),
  };

  // Basic validation
  if (!payload.first_name || !payload.last_name || !payload.email || !payload.message) {
    alert('Please fill all required fields.');
    return;
  }

  const submitBtn = form.querySelector('button[type=submit], .btn-send');
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending…';
  }

  try {
    const res = await fetch('<?= PROJECT_URL ?>/contact_process.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      credentials: 'include',
    });
    const json = await res.json().catch(() => ({}));
    if (res.ok && json.success) {
      alert(json.message || 'Thank you! We have received your message.');
      form.reset();
    } else {
      alert(json.message || 'Submission failed. Please try again.');
    }
  } catch (err) {
    console.error(err);
    alert('Network error. Please try again later.');
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Send Message →';
    }
  }
});

// Load public packages and populate the package select and prices
async function loadPackages() {
  try {
    const res = await fetch('/api/packages.php');
    if (!res.ok) return;
    const payload = await res.json();
    if (!payload.success) return;
    const packages = payload.data || payload;

    // Populate package select in registration panel
    const sel = document.querySelector('#regForm select[name="package"]');
    if (sel) {
      sel.innerHTML = '<option value="">— Select a tour —</option>' + packages.map(p => {
        return `<option value="${(p.title || p.slug)?.replace(/"/g,'')}">${(p.title || p.slug)}</option>`;
      }).join('');
    }

    // Set price text on package cards for the first N packages
    const priceEls = document.querySelectorAll('.pkg-price-val');
    packages.slice(0, priceEls.length).forEach((p, i) => {
      const priceText = p.price_from ? (p.price_from > 0 ? ('$' + Number(p.price_from).toLocaleString()) : 'On Request') : '';
      priceEls[i].textContent = priceText;
    });
  } catch (e) {
    console.warn('Could not load packages:', e);
  }
}

// Run once on page load
loadPackages();

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeReg();
});

// ---- SCROLL REVEAL ----
const reveals = document.querySelectorAll('.reveal');
const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry, i) => {
    if (entry.isIntersecting) {
      entry.target.style.transitionDelay = (i * 0.08) + 's';
      entry.target.classList.add('visible');
    }
  });
}, { threshold: 0.1 });

reveals.forEach(r => observer.observe(r));

// ---- PAUSE TESTIMONIALS ON HOVER ----
document.querySelectorAll('.testi-track-wrap').forEach(wrap => {
  wrap.addEventListener('mouseenter', () => {
    wrap.querySelectorAll('.testi-track').forEach(t => t.classList.add('paused'));
  });
  wrap.addEventListener('mouseleave', () => {
    wrap.querySelectorAll('.testi-track').forEach(t => t.classList.remove('paused'));
  });
});

// ---- COUNTER ANIMATION ----
function animateCounter(el, target, suffix = '') {
  let start = 0;
  const duration = 2000;
  const step = (timestamp) => {
    if (!start) start = timestamp;
    const progress = Math.min((timestamp - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(eased * target) + suffix;
    if (progress < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

const statsObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      const nums = [
        { el: document.querySelectorAll('.stat-number')[0], val: 12, suffix: '+' },
        { el: document.querySelectorAll('.stat-number')[1], val: 2400, suffix: '+' },
        { el: document.querySelectorAll('.stat-number')[2], val: 18, suffix: '' },
        { el: document.querySelectorAll('.stat-number')[3], val: 98, suffix: '%' },
      ];
      nums.forEach(n => animateCounter(n.el, n.val, n.suffix));
      statsObserver.disconnect();
    }
  });
}, { threshold: 0.5 });

const statsBar = document.querySelector('.stats-bar');
if (statsBar) statsObserver.observe(statsBar);
</script>
</body>
</html>
