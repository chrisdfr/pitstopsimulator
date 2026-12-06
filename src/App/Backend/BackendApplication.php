<?php

/*
*
* BackendApplication.php
* @Auteur : Christophe Dufour
*
* Application orientée administrateur.
*/

namespace App\Backend;

use ChrisDfr\Framework\Application;
use ChrisDfr\Framework\Config\Config;
use ChrisDfr\Framework\Config\Link;
use ChrisDfr\Framework\Factories\DBFactory;
use ChrisDfr\Framework\Factories\Enums\DatabaseAPI;
use ChrisDfr\Framework\Handlers\Enums\State;

class BackendApplication extends Application
{
	/**
	 * Constructeur
	 */
	public function __construct(string $rootir)
	{
		parent::__construct($rootir, __DIR__);
		
		// Affichage des erreus et enregistrement dans un fichier
		$this->errorsHandler->displayErrors(State::On);
		$this->errorsHandler->logErrors(State::On);
		$this->errorsHandler->errorLog($this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, '/log/error_log.log'));

		// Chargement des fichiers de configuration
		$configFile = $this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, "/config/conf.json");
		Config::load($configFile);
		$linkFile = $this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, "/config/link.json");
		Link::load($linkFile);

		// Enregistrement des exceptions dans un fichier
		$this->errorsHandler->filename = $this->rootDir . str_replace('/', DIRECTORY_SEPARATOR, "/log/errors.log");

		// Dans quel envirennement sommes nous ?
		if(Config::$setting['global']['environment'] == "dev") {
			$this->errorsHandler->view = "detectedError";
		}

		if(Config::$setting['global']['environment'] == "prod") {
			$this->errorsHandler->displayErrors(State::Off);
			$this->errorsHandler->view = "unknownError";
		}

		$this->errorsHandler->setErrorHandler();
		$this->errorsHandler->setExceptionHandler();

		// Connexion à la base de données
		$this->dbFactory = new DBFactory(DatabaseAPI::from(Config::$setting['database']['api']),
															Config::$setting['database']['dbname'], 
															Config::$setting['database']['username'],
															Config::$setting['database']['password']);
	}
	
	/**
	 * Lance l'application
	 * 
	 * @return void
	 */
	public function run(): void
	{
		if($this->user->isAuthenticated()) {
			$controller = $this->getController(__NAMESPACE__);
		}
		else {
			$controller = new \App\Backend\Controllers\Connection\ConnectionController($this,'Connection', 'index');
		}

		$controller->execute();

		$this->httpResponse->view = $controller->view;
		$this->httpResponse->render();
	}
	
}
