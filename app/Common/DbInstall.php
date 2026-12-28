<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * INSTALL DE LA DB
 */
class DbInstall
{
	/********************************************************************************************************
	 * VERIFIE LA CONNEXION À LA DB  :  IDEM objPDO()
	 ********************************************************************************************************/
	public static function dbControl($db_host, $db_login, $db_password, $db_name)
	{
		////	INSTANCIE PDO
		try{
			////	CRÉÉ UNE CONNEXION PDO  (Erreurs via PDOException  +  Désactive l'émulation des requêtes préparées)
			$pdoOptions=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false];
			$objPDO=new PDO("mysql:host=".$db_host.";dbname=".$db_name.";charset=utf8mb4;", $db_login, $db_password, $pdoOptions);
			////	VÉRIF L'EXISTANCE DE LA TABLE PRINCIPALE
			$query=$objPDO->query('SELECT * FROM ap_agora');
			if(!empty($query->fetch(PDO::FETCH_ASSOC)))  {return "errorDbExist";}
		}
		////	ERREUR DE PDO
		////	codes erreur :  2002 = DB server inaccessible  ||  1045/1698 = login/password erroné  ||  1044 = user sans accès à la DB  ||  1049 = DB absente  ||  1146 = table 'ap_agora' absente
		catch(PDOException $except){
			$errCode=$except->errorInfo[1] ?? $except->getCode();									//Récupère le code d'erreur MySQL via errorInfo  (getCode() en secours mais moins fiable)
			if(in_array($errCode,[2002,1045,1698,1044]))	{return "errorDbConnection";}			//Erreur de connexion ou d'authentification à la DB
			elseif($errCode==1049)							{return "errorDbAbsent";}				//DB absente
			elseif($errCode!=1146)							{return "PDO ERROR CODE ".$errCode;}	//Autre code erreur, sauf 1146 car vérifie si la DB est déjà installée (cf query "ap_agora" ci-dessus)
		}
		////	DB DISPONIBLE
		return "dbAvailable";
	}

	/********************************************************************************************************
	 * FORMATE UNE VALEUR DANS UNE REQUETE
	 ********************************************************************************************************/
	public static function format($objPDO, $value)
	{
		$value=trim((string)$value);							//Cast la $value
		return empty($value) ? "NULL" : $objPDO->quote($value);	//Résultat filtré par pdo (addslashes, quotes, etc)
	}

	/********************************************************************************************
	 * ACTION : INSTALL LA BDD AVEC LES PARAMETRES DE BASE  (pas de "trad()"!)
	 ********************************************************************************************/
	public static function initParams($objPDO, $installParams)
	{
		if(!empty($objPDO) && !empty($installParams)){
			//Créé les variables de l'Array
			extract($installParams);
			//Paramétrage général  +  Espace principal  +  User principal (admin dénéral)
			$objPDO->query("UPDATE ap_agora SET `name`=".self::format($objPDO,$spaceName).", `version_agora`=".self::format($objPDO,$version_agora).", `timezone`=".self::format($objPDO,$spaceTimeZone).", `lang`=".self::format($objPDO,$spaceLang).", `dateUpdateDb`=NOW()");
			$objPDO->query("UPDATE ap_space SET `name`=".self::format($objPDO,$spaceName).", `description`=".self::format($objPDO,$spaceDescription).", `public`=".self::format($objPDO,$spacePublic)." WHERE `_id`=1");
			$objPDO->query("UPDATE ap_user  SET `login`=".self::format($objPDO,$adminMailLogin).", `password`=".self::format($objPDO,$adminPassword).", `name`=".self::format($objPDO,$adminName).", `firstName`=".self::format($objPDO,$adminFirstName).", `mail`=".self::format($objPDO,$adminMailLogin)." WHERE `_id`=1");
		}
	}
}