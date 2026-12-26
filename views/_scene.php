<?php // Jede bewegte Figur ist ein eigenes Element, damit der Browser sie nur verschiebt und nichts neu malt. data-x: Tiefe für den Zeiger, siehe app.js ?>
<div class="scene" aria-hidden="true">
  <div class="sun" data-x=".5"></div>
  <img class="l far" data-x="-.4" src="/assets/scene-far.svg" alt="">
  <img class="l city" data-x="-.9" src="/assets/scene-city.svg" alt="">
  <div class="night"></div>
  <div class="l city" data-x="-.9"><img class="l lights" src="/assets/scene-lights.svg" alt=""></div>
  <div class="water"></div>
  <div class="l shore" data-x="-1.5">
    <img class="l" src="/assets/scene-shore.svg" alt="">
    <div class="road"><?php foreach (['#ffd08a', '#ff7f9f', '#8fd3f4', '#fbeee6'] as $i => $paint): ?><svg class="drive d<?= $i ?>" viewBox="0 0 300 96"><?php require ROOT . '/views/_car.php'; ?></svg><?php endforeach; ?></div>
    <svg class="yacht" viewBox="0 0 200 64"><path d="M0,34h190l-26,26H14zM48,34l15,-20h70l20,20zM74,14l8,-13h38l11,13z" fill="#ffe3bd"/><path d="M66,31l7,-10h56l10,10z" fill="#7a4fa6"/></svg>
    <svg class="glints" viewBox="0 780 1920 120"><path d="M220,800q90,-5 180,0q-90,5 -180,0zM560,836q120,-6 240,0q-120,6 -240,0zM980,806q70,-4 140,0q-70,4 -140,0zM1290,842q130,-6 260,0q-130,6 -260,0zM60,862q120,-6 240,0q-120,6 -240,0zM1500,812q60,-4 120,0q-60,4 -120,0z"/></svg>
    <svg class="glints g2" viewBox="0 780 1920 120"><path d="M420,816q80,-5 160,0q-80,5 -160,0zM760,866q140,-7 280,0q-140,7 -280,0zM1130,828q80,-5 160,0q-80,5 -160,0zM1620,860q100,-6 200,0q-100,6 -200,0zM90,826q60,-4 120,0q-60,4 -120,0z"/></svg>
    <div class="flock"><?php for ($i = 0; $i < 3; $i++): ?><svg class="bird b<?= $i ?>" viewBox="0 -14 70 32"><path d="M0,0q18,-16 34,3q18,-16 36,-6q-21,0 -35,17q-14,-17 -35,-14z"/></svg><?php endfor; ?></div>
  </div>
  <div class="palm a" data-x="-2.6"><img src="/assets/palm-a.svg" alt=""></div>
  <div class="palm b" data-x="-2.6"><img src="/assets/palm-b.svg" alt=""></div>
</div>
