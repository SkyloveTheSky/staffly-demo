<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Validation d'inscription démo</title>
</head>
<body style="font-family: sans-serif; max-width: 640px; margin: 48px auto; padding: 0 20px; color: #1f2937;">
    @php
        $status = $outcome ?? $registration->status;
        $messages = [
            'approved' => 'Le compte a été créé et peut maintenant se connecter.',
            'rejected' => 'La demande a été refusée.',
            'expired' => 'Le lien ou la demande a expiré. Le demandeur peut envoyer une nouvelle demande.',
            'email_exists' => 'Un compte existe déjà avec cette adresse. La demande a été annulée.',
            'pending' => 'Cette demande est en attente de votre décision.',
        ];
    @endphp

    <h1>Validation d'inscription démo</h1>
    <p>{{ $messages[$status] ?? 'Cette demande a déjà été traitée.' }}</p>

    @if ($canDecide)
        <dl>
            <dt>Type de compte</dt>
            <dd>{{ $registration->role === 'admin' ? 'Administrateur' : 'Employé' }}</dd>
            <dt>Nom</dt>
            <dd>{{ $registration->first_name }} {{ $registration->last_name }}</dd>
            <dt>E-mail</dt>
            <dd>{{ $registration->email }}</dd>
            <dt>Téléphone</dt>
            <dd>{{ $registration->phone }}</dd>
        </dl>

        <form method="post" action="{{ request()->fullUrl() }}" style="display: flex; gap: 12px; margin-top: 24px;">
            @csrf
            <button type="submit" name="decision" value="approve">Approuver et créer le compte</button>
            <button type="submit" name="decision" value="reject">Refuser</button>
        </form>
    @endif
</body>
</html>
