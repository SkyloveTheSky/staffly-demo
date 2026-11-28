<h1>Nouvelle demande d’accès à la démo</h1>

<p>Une demande d’inscription {{ $registration->role === 'admin' ? 'administrateur' : 'employé' }} attend votre validation.</p>

<ul>
    <li>Nom : {{ $registration->first_name }} {{ $registration->last_name }}</li>
    <li>E-mail : {{ $registration->email }}</li>
    <li>Téléphone : {{ $registration->phone }}</li>
</ul>

<p>Le lien ci-dessous est valable 48 heures et ne peut être utilisé qu’une seule fois.</p>

<p><a href="{{ $reviewUrl }}">Examiner et valider la demande</a></p>
