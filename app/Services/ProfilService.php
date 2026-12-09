<?php

namespace App\Services;

use App\Models\EnseignantModel;

/**
 * Logique métier du profil enseignant : lecture, mise à jour, mot de passe.
 */
class ProfilService
{
    private EnseignantModel $modeleEnseignant;

    public function __construct(?EnseignantModel $modeleEnseignant = null)
    {
        $this->modeleEnseignant = $modeleEnseignant ?? new EnseignantModel();
    }

    public function obtenirProfil(string $code): ?array
    {
        return $this->modeleEnseignant->find($code);
    }

    public function mettreAJourProfil(string $code, array $donnees): void
    {
        $this->modeleEnseignant->update($code, $donnees);
    }

    public function changerMotDePasse(string $code, string $motDePasseActuel, string $nouveauMotDePasse): bool
    {
        $utilisateur = $this->modeleEnseignant->find($code);

        if (! $utilisateur || ! password_verify($motDePasseActuel, $utilisateur['password'])) {
            return false;
        }

        $this->modeleEnseignant->update($code, [
            'password' => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
        ]);

        return true;
    }
}
