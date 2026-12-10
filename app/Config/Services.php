<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */

    public static function notification(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('notification');
        }

        return new \App\Services\NotificationService();
    }

    public static function ds(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('ds');
        }

        return new \App\Services\DsService();
    }

    public static function enseignant(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('enseignant');
        }

        return new \App\Services\EnseignantService();
    }

    public static function mail(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('mail');
        }

        return new \App\Services\MailService();
    }

    public static function connexion(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('connexion');
        }

        return new \App\Services\ConnexionService();
    }

    public static function profil(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('profil');
        }

        return new \App\Services\ProfilService();
    }

    public static function rattrapage(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('rattrapage');
        }

        return new \App\Services\RattrapageService();
    }

    public static function ressource(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('ressource');
        }

        return new \App\Services\RessourceService();
    }
}
