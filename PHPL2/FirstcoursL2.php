<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>FORMULAIRE</title>
</head>
<body>
  <div class="card" role="region" aria-label="Formulaire d'inscription">
    <h1>Formulaire d'inscription</h1>

    <form id="signupForm" action="#" method="post" novalidate>
      <div>
        <label for="firstname">Prénom *</label>
        <input id="firstname" name="firstname" type="text" required minlength="2" placeholder="entrez vptre prenom" />
      </div>

      <div>
        <label for="lastname">Nom </label>
        <input id="lastname" name="lastname" type="text" required minlength="2" placeholder="entrez votre nom" />
      </div>


      <div>
        <label for="phone">Téléphone</label>
        <input id="phone" name="phone" type="tel" pattern="^\+?[0-9\s\-\(\)]{6,25}$" placeholder="saisissez votre numero" />
      </div>

      <div>
        <label for="birthdate">Date de naissance</label>
        <input id="birthdate" name="birthdate" type="date" required />
      </div>

      <div>
        <label for="gender">Genre</label>
        <select id="gender" name="gender"required>
          <option value="female">Femme</option>
          <option value="male">Homme</option>
        </select>
      </div>
    <button type="button">submit</button>