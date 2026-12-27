<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * CLASSE DE CONNEXION À LA DB
 */
class Db
{
	private static $_objPDO=null;

	/********************************************************************************************************
	 * RENVOIE UN OBJET PDO
	 ********************************************************************************************************/
	private static function objPDO()
	{
		////	INSTANCIE PDO
		if(self::$_objPDO===null){
			try{
				////	VERIF LA PRESENCE DES PARAMETRES DE CONNEXION
				if(!defined("db_host") || !defined("db_name") || !defined("db_login") || !defined("db_password"))	{throw new PDOException("dbInstall");}
				////	CRÉÉ UNE CONNEXION PDO 
				$pdoOptions=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false];//Erreurs via PDOException  +  Désactive l'émulation des requêtes préparées
				self::$_objPDO=new PDO("mysql:host=".db_host.";dbname=".db_name.";charset=utf8mb4;", db_login, db_password, $pdoOptions);
				////	VERIF LA CONNEXION PDO
				if(!is_object(self::$_objPDO))  {throw new PDOException("dbInstall");}
				////	TABLE PRINCIPALE ABSENTE : RENVOIE L'EXCEPTION AVEC CODE 1146 POUR L'INSTALL (cf ci-dessous)
				if(Req::isHost()==false)  {$apAgora=self::$_objPDO->query('SELECT * FROM ap_agora');}
			}
			////	ERREUR DE PDO
			////	2002 : DB server inaccessible  ||  1045/1698 : login/password erroné  ||  1049 : DB absente  ||  1146 : table 'ap_agora' absente  ||  1044 : user sans accès à la DB
			catch(PDOException $except){
				$errCode	=$except->errorInfo[1] ?? $except->getCode();														//Récupère le code d'erreur MySQL via errorInfo  (getCode() en secours mais moins fiable)
				$errMessage	=$except->errorInfo[2] ?? $except->getMessage();													//Filtre le message d'erreur (Stack trace & Co)
				$isInstallError=(in_array($errCode,[2002,1045,1698,1049,1146,1044]) || preg_match("/dbInstall/i",$errMessage));	//DB inaccessible ou non paramétrée
				if(Req::isInstalling()==false && $isInstallError==true){														//Erreur d'accès à la DB : 
					Ctrl::redir("index.php?ctrl=offline&action=install&disconnect=1");											//- Redir vers l'install
				}else{																											//Erreur SQL & Co :
					throw new Exception($errMessage);																			//- Renvoie le message d'erreur au requeteur principal
				}
			}
		}
		////	Renvoi l'objet PDO
		return self::$_objPDO;
	}

	/********************************************************************************************************
	 * EXÉCUTE UNE REQUÊTE SQL (INSERT/UPDATE/DELETE/ETC)
	 ********************************************************************************************************/
	public static function query($sqlQuery, $returnLastInsertId=false)
	{
		$queryResult=self::objPDO()->query($sqlQuery);
		if($returnLastInsertId==true)	{return self::objPDO()->lastInsertId();}
		else							{return $queryResult;}
	}

	/********************************************************************************************************
	 * RETOURNE UN TABLEAU DE RÉSULTAT (tous les résultats)
	 ********************************************************************************************************/
	public static function getTab($sqlQuery)
	{
		$result=self::objPDO()->query($sqlQuery);
		return $result->fetchAll(PDO::FETCH_ASSOC);
	}

	/********************************************************************************************************
	 * RETOURNE UN TABLEAU D'OBJETS (avec "_id" en key)
	 ********************************************************************************************************/
	public static function getObjTab($objectType, $sqlQuery)
	{
		$returnTab=[];
		$result=self::objPDO()->query($sqlQuery);
		foreach($result->fetchAll(PDO::FETCH_ASSOC) as $objValues)
			{$returnTab[$objValues["_id"]]=Ctrl::getObj($objectType, $objValues);}//Récupère l'objet en cache (pas de "FETCH_CLASS")
		return $returnTab;
	}

	/********************************************************************************************************
	 * RETOURNE UNE LIGNE DE RESULTAT (1ere ligne)
	 ********************************************************************************************************/
	public static function getLine($sqlQuery)
	{
		$result=self::objPDO()->query($sqlQuery);
		return $result->fetch(PDO::FETCH_ASSOC);
	}

	/********************************************************************************************************
	 * RETOURNE UNE COLONNE D'ENREGISTREMENTS  (1er champ de chaque enregistrement : _id ou autre)
	 ********************************************************************************************************/
	public static function getCol($sqlQuery)
	{
		$result=self::objPDO()->query($sqlQuery);
		return $result->fetchAll(PDO::FETCH_COLUMN,0);
	}

	/********************************************************************************************************
	 * RETOURNE LA VALEUR D'UN CHAMP (1er champ de la 1ere ligne)
	 ********************************************************************************************************/
	public static function getVal($sqlQuery)
	{
		$result=self::objPDO()->query($sqlQuery);
		$record=$result->fetch(PDO::FETCH_NUM);
		if(!empty($record))  {return $record[0];}
	}

	/********************************************************************************************************
	 * NUMERO DE VERSION DE MARIADB
	 ********************************************************************************************************/
	public static function dbVersion()
	{
		$dbVersion=self::getVal("select version()");												//Ex: "10.5.55-MariaDB-Ubuntu55"
		return (preg_match("/maria/i",$dbVersion)?"MariaDB":"MySql").' '.strtok($dbVersion,'-');	//Ex: "MariaDb 10.5.55" (MariaDb/Mysql + numero de version simplifié)
	}

	/********************************************************************************************************
	 * FORMATE UNE VALEUR DANS UNE REQUETE INSERT/UPDATE
	 ********************************************************************************************************/
	public static function format($value, $options=null)
	{
		$value=trim((string)$value);
		if(empty($value))  {return 'NULL';}
		else{
			if(stristr((string)$options,"sqlLike"))		{$value='%'.Txt::clean($value).'%';}					//Recherche via "LIKE" ("sqlPlugins()", etc)
			if(stristr((string)$options,"inputDate"))	{$value=Txt::formatDate($value,"inputDate","dbDate");}	//Formate la date d'un datepicker
			return self::objPDO()->quote($value);																//Résultat filtré par pdo (addslashes, quotes, etc)
		}
	}

	/********************************************************************************************
	 * RECUPERE UNE VALEUR GET/POST, A FORMATER POUR UNE REQUETE INSERT/UPDATE
	 ********************************************************************************************/
	public static function param($keyParam, $options=null)
	{
		return self::format(Req::param($keyParam),$options);
	}
	
	/********************************************************************************************************
	 * FORMAT UN TABLEAU DANS UNE REQUETTE
	 ********************************************************************************************************/
	public static function formatTab2txt($text)
	{
		return Db::format(Txt::tab2txt($text));
	}

	/******************************************************************************************************************************************
	 * FORMATE LA DATE ACTUELLE D'UN CHAMP "DATETIME", AVEC LE TIMEZONE SPÉCIFIÉ (équivalent à "now()", cf. "date_default_timezone_set()")
	 ******************************************************************************************************************************************/
	public static function dateNow()
	{
		return "'".date("Y-m-d H:i:s")."'";
	}



	/********************************************************************************************************
	 *************************************        SPECIFIC      *********************************************
	 ********************************************************************************************************/


	 
	/********************************************************************************************************
	 * SAUVEGARDE LA DB
	 ********************************************************************************************************/
	public static function getDump()
	{
		$dumpPath=PATH_DATAS."BackupDatabase_".db_name.".sql";
		//// Récupère le dump via "shell_exec()"
		if(Req::isLinux() && function_exists('shell_exec')){
			shell_exec("mysqldump --user=".escapeshellarg(db_login)." --password=".escapeshellarg(db_password)." --host=".escapeshellarg(db_host)." ".escapeshellarg(db_name)." > ".escapeshellarg($dumpPath));
		}
		//// Créé un dump
		else{
			//// Recupere chaque table
			$dumpTxt="";
			foreach(self::getCol("SHOW TABLES FROM `".db_name."`") as $tableName)
			{
				//// Structure de la table
				$sqlTmp=self::getLine("SHOW CREATE TABLE `".$tableName."`");
				$dumpTxt.=$sqlTmp["Create Table"].";\r\n\r\n";
				//// Contenu de la table
				foreach(self::getTab("SELECT * FROM `".$tableName."`") as $tmpRecord){
					$dumpTxt.="INSERT INTO `".$tableName."` VALUES(";
					foreach($tmpRecord as $tmpField){
						$dumpTxt.=(is_null($tmpField))  ?  "NULL,"  :  self::objPDO()->quote($tmpField).",";//Tjs utiliser "is_null"
					}
					$dumpTxt=trim($dumpTxt,",");
					$dumpTxt.=");\r\n\r\n";
				}
			}
			//// Enregistre le fichier sql
			$fp=fopen($dumpPath, "w");
			fwrite($fp, $dumpTxt);
			fclose($fp);
		}
		//// Supprime si besoin l'ancien dump
		$dumpOldPath=str_replace("BackupDatabase","BackupMysql",$dumpPath);
		if(is_file($dumpOldPath))  {File::rm($dumpOldPath);}
		//// Retourne le path du dump
		return $dumpPath;
	}
}