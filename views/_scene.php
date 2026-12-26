<div class="scene" aria-hidden="true">
  <div class="sun"></div>
  <img class="l far" src="/assets/scene-far.svg" alt="">
  <img class="l city" src="/assets/scene-city.svg" alt="">
  <img class="l city lights" src="/assets/scene-lights.svg" alt="">
  <div class="water"></div>
  <img class="l shore" src="/assets/scene-shore.svg" alt="">
  <svg class="l shore" viewBox="0 0 1920 900">
    <g class="road"><?php foreach (['#ffd08a', '#ff7f9f', '#8fd3f4', '#fbeee6'] as $i => $paint): ?><g class="drive d<?= $i ?>"><g transform="scale(.17)"><?php require ROOT . '/views/_car.php'; ?></g></g><?php endforeach; ?></g>
    <g class="yacht"><path d="M0,34h190l-26,26H14zM48,34l15,-20h70l20,20zM74,14l8,-13h38l11,13z" fill="#ffe3bd"/><path d="M66,31l7,-10h56l10,10z" fill="#7a4fa6"/></g>
    <g class="glints"><path d="M220,800q90,-5 180,0q-90,5 -180,0zM560,836q120,-6 240,0q-120,6 -240,0zM980,806q70,-4 140,0q-70,4 -140,0zM1290,842q130,-6 260,0q-130,6 -260,0zM60,862q120,-6 240,0q-120,6 -240,0zM1500,812q60,-4 120,0q-60,4 -120,0z"/></g>
    <g class="glints g2"><path d="M420,816q80,-5 160,0q-80,5 -160,0zM760,866q140,-7 280,0q-140,7 -280,0zM1130,828q80,-5 160,0q-80,5 -160,0zM1620,860q100,-6 200,0q-100,6 -200,0zM90,826q60,-4 120,0q-60,4 -120,0z"/></g>
    <g class="flock"><?php foreach ([[0, 0, 1], [62, 26, .8], [-46, 34, .7]] as [$x, $y, $s]): ?><g transform="translate(<?= "$x $y" ?>) scale(<?= $s ?>)"><path class="bird" d="M0,0q18,-16 34,3q18,-16 36,-6q-21,0 -35,17q-14,-17 -35,-14z"/></g><?php endforeach; ?></g>
  </svg>
  <img class="palm a" src="/assets/palm-a.svg" alt="">
  <img class="palm b" src="/assets/palm-b.svg" alt="">
</div>
