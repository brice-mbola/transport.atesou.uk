<?php
// « Mon solde » : chaque employé qui a un compte voit ses propres primes de voyage (jamais celles des autres).
class CompteController extends Controller {
  protected $roles = null;   // tout utilisateur connecté
  function index(){ $emp=Prime::employeDe(Auth::user()['id']); $rows=Prime::pourEmploye($emp);
    $this->render('compte/index',['emp'=>$emp,'rows'=>$rows,'tot'=>Prime::totaux($rows)]); }
}
