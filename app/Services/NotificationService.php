<?php

namespace App\Services;

class NotificationService
{
	public function notifierCreationDs($enseignant, $dsInfo, $nomsAbsents)
	{
		if (empty($enseignant['email'])) {
			return false;
		}

		$message = '<p>Bonjour ' . $enseignant['prenom'] . ',</p>'
			. '<p>Un nouveau DS a été ajouté avec succès.</p>'
			. '<p><b>Détails de l\'examen :</b><br>'
			. 'Date : ' . $dsInfo['date_ds'] . '<br>'
			. 'Heure : ' . $dsInfo['heure_debut'] . '<br>'
			. 'Ressource : ' . $dsInfo['code_ressource'] . '<br>'
			. 'Type : ' . $dsInfo['type_exam'] . '<br>'
			. 'Durée : ' . $dsInfo['duree_minutes'] . ' minutes<br><br>'
			. 'Lien vers le DS : <a href="' . base_url('ds/detail/' . $dsInfo['id_ds']) . '">Cliquez ici</a></p><br>'
			. '<p>Les participants aux rattrapages sont :</p><br>';

		foreach ($nomsAbsents as $nomEtudiant) {
			$message .= '<p> - ' . $nomEtudiant . '</p><br>';
		}
		$message .= '<p>Cordialement,<br>L\'équipe MYSGRDS.</p>';

		return $this->envoyerEmail($enseignant['email'], 'Nouveau DS Ajouté', $message);
	}

	public function notifierModificationDs($enseignant, $dsInfo, $nomsAbsents)
	{
		if (empty($enseignant['email'])) {
			return false;
		}

		$message = '<p>Bonjour ' . $enseignant['nom'] . ',</p>'
			. '<p>Le DS prévu le ' . $dsInfo['ancienne_date'] . ' a été modifié.</p>'
			. '<p><b>Nouveaux détails de l\'examen :</b><br>'
			. 'Date : ' . $dsInfo['date_ds'] . '<br>'
			. 'Heure : ' . $dsInfo['heure_debut'] . '<br>'
			. 'Type : ' . $dsInfo['type_exam'] . '<br>'
			. 'Durée : ' . $dsInfo['duree_minutes'] . ' minutes<br><br>'
			. 'Lien vers le DS : <a href="' . base_url('ds/detail/' . $dsInfo['id_ds']) . '">Cliquez ici</a></p><br>'
			. '<p>Les participants aux rattrapages sont :</p><br>';

		foreach ($nomsAbsents as $nomEtudiant) {
			$message .= '<p> - ' . $nomEtudiant . '</p><br>';
		}
		$message .= '<p>Cordialement,<br>L\'équipe MYSGRDS.</p>';

		return $this->envoyerEmail($enseignant['email'], 'DS Modifié', $message);
	}

	private function envoyerEmail($destinataire, $sujet, $message)
	{
		$emailService = service('email');
		$emailService->setTo($destinataire);
		$emailService->setSubject($sujet);
		$emailService->setMessage($message);

		return $emailService->send();
	}
}
