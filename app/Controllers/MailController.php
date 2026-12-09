<?php

namespace App\Controllers;

class MailController extends BaseController
{
	public function sendMail(string $to, string $subject, string $message)
	{
		$mailService = service('mailService');

		if ($mailService->envoyer($to, $subject, $message)) {
			echo 'E-mail envoyé avec succès.';
		} else {
			echo 'Échec de l\'envoi de l\'e-mail. Erreur : ' . $mailService->obtenirDerniereErreur();
		}
	}
}
