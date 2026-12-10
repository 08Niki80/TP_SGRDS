<?php

namespace App\Services;

use CodeIgniter\Email\Email;

/**
 * Envoi d'e-mails. Les autres services (ex. ConnexionService) passent par lui
 */
class MailService
{
	private Email $email;
	private string $derniereErreur = '';

	public function __construct(?Email $email = null)
	{
		$this->email = $email ?? \Config\Services::email();
	}

	public function envoyer(string $destinataire, string $sujet, string $message): bool
	{
		$this->derniereErreur = '';

		$this->email->clear();
		$this->email->setTo($destinataire);
		$this->email->setSubject($sujet);
		$this->email->setMessage($message);

		$envoye = $this->email->send(false);

		if (! $envoye) {
			$this->derniereErreur = $this->email->printDebugger(['headers']);
		}

		$this->email->clear();

		return $envoye;
	}

	public function obtenirDerniereErreur(): string
	{
		return $this->derniereErreur;
	}
}
