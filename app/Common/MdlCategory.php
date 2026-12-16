<?php
/**
* This file is part of the Agora-Project Software package
*
* @copyleft Agora-Project <https://www.agora-project.net>
* @license GNU General Public License (GPL-2.0)
*/


/*
 * CLASSE DES OBJETS DE TYPE "CATEGORY"  :  CATEGORIES D'EVT / THEMES DE SUJET / COLONNES KANBAN
 */
 class MdlCategory extends MdlObject
{
	const dbParentTable=null;	//Table des catégories :  ap_taskStatus / ap_calendarCategory / ap_forumTheme
	const dbParentField=null;	//Nom du champ dans la table de l'objet :  _idStatus / _idCat / _idTheme
	public static $requiredFields=["title"];
	public static $sortFields=["title@asc","title@desc"];

	/********************************************************************************************************
	 * SURCHARGE : CONSTRUCTEUR
	 ********************************************************************************************************/
	public function __construct($objIdOrValues=null)
	{
		parent::__construct($objIdOrValues);
		$this->spaceIds=Txt::txt2tab($this->_idSpaces);			//Espaces où l'objet est visible
		if(empty($this->color))  {$this->color="#555555";}		//Couleur par défaut : toujours sur 6 valeurs (cf "contrastColor()")
	}

	/********************************************************************************************************
	 * SURCHARGE : TITRE ET COULEUR DE L'OBJET
	 ********************************************************************************************************/
	public function getLabel($maxSize=50)
	{
		if($this->allCategories==true)	{return '<img src="app/img/categories.svg" class="categoryColorImg">'.Txt::trad(static::tradPrefix."_CAT_showAll");}
		else							{return '<span class="categoryColor" style="background:'.$this->color.'">&nbsp;</span>'.Txt::reduce(ucfirst($this->title),$maxSize);}
	}

	/********************************************************************************************************
	 * LISTE DES CATEGORIES A AFFICHER
	 * $mode : "display" / "select" / "edit"
	 ********************************************************************************************************/
	public static function catList($mode="display", $_idCategory=null)
	{
		//// Liste des categories
		$sqlFilter=($mode=="edit" && Ctrl::$curUser->isGeneralAdmin())  ?  null  :  " WHERE _idSpaces IS NULL OR _idSpaces LIKE '%@".Ctrl::$curSpace->_id."@%'";	//Sélection filtrée par espace ?
		if($mode=="select" && !empty($_idCategory))  {$sqlFilter.="OR _id=".(int)$_idCategory;}																		//Spécifie la catégorie d'un objet en cours d'édition, avec affichage de "selectInput()"
		$catList=Db::getObjTab(static::objectType, "SELECT * FROM ".static::dbTable." ".$sqlFilter." ORDER BY `rank`, `title`");
		//// Edition des categories : vérif le droit d'édition à chacune
		if($mode=="edit"){
			foreach($catList as $tmpKey=>$tmpObj){
				if($tmpObj->editRight()==false)  {unset($catList[$tmpKey]);}
			}
			array_push($catList, new static(["_id"=>0]));
		}
		//// Menu de filtrage par categorie : ajoute le pseudo theme "allCategories" en début de liste
		elseif($mode=="display"){
			array_unshift($catList, new static(["allCategories"=>true]));
		}
		//// Renvoie la liste des catégories
		return $catList;
	}

	/********************************************************************************************************
	 * SQL : INIT LE FILTRE DES CATEGORIES ET RENVOIE LA SELECTION SQL
	 ********************************************************************************************************/
	public static function sqlCategoryFilter()
	{
		//// Initialise le filtre des catégories : cf. "VueCategoryMenu.php"  (static::objectType : "forumTheme", "taskStatus", etc)
		if(Req::isParam("_idCategoryFilter"))								{$_SESSION["_idCategoryFilter"][static::objectType]=(int)Req::param("_idCategoryFilter");}
		elseif(empty($_SESSION["_idCategoryFilter"][static::objectType]))	{$_SESSION["_idCategoryFilter"][static::objectType]=null;}
		//// Renvoie le filtre SQL, avec un espace avant/après (ex:  " AND `_idTheme`=55 ")
		if(!empty($_SESSION["_idCategoryFilter"][static::objectType]))  {return " AND `".static::dbParentField."`=".(int)$_SESSION["_idCategoryFilter"][static::objectType]." ";}
	}

	/********************************************************************************************************
	 * VUE : MENU POUR FILTRER L'AFFICHAGE PAR CATEGORIE
	 ********************************************************************************************************/
	public static function displayMenu()
	{
		$vDatas["tradPrefix"]=static::tradPrefix;
		$vDatas["categoryList"]=static::catList();
		$vDatas["_idCategoryFilter"]=$_SESSION["_idCategoryFilter"][static::objectType] ?? null;//catégorie affichée
		if(static::addRight())	{$vDatas["urlEditObjects"]="index.php?ctrl=object&action=VueCategoryEdit&objectType=".static::objectType;}									
		return Ctrl::getVue(Req::commonPath."VueCategoryMenu.php",$vDatas);
	}

	/********************************************************************************************************
	 * INPUT <SELECT> DE LA CATEGORIE : ÉDITION D'UN OBJET  TASK / EVT / THEME 
	 ********************************************************************************************************/
	public static function selectInput($_idCategory)
	{
		$categoryList=static::catList("select",$_idCategory);
		if(!empty($categoryList)){
			////	Categorie courante (Ex: thème du nouveu sujet)
			if(!empty($_SESSION["_idCategoryFilter"][static::objectType]))
				{$_idCategory=$_SESSION["_idCategoryFilter"][static::objectType];}
			////	Liste les categories
			$options=null;
			foreach($categoryList as $category){
				$selected=($category->_id==$_idCategory)  ?  'selected'  :  null;
				$options.='<option value="'.$category->_id.'" data-bgcolor="'.$category->color.'" '.$selected.'>'.$category->title.'</option>';
			}
			////	Retourne le <select>  et  lance selectBgColor() via trigger("change")
			return '<img src="app/img/categories.svg">
					<select name="'.static::dbParentField.'" id="selectInputCategory">
						<option value="">'.Txt::trad(static::tradPrefix."_CAT_undefined").' :</option>
						'.$options.'
					</select>
					<script> ready(function(){  $("#selectInputCategory").trigger("change");  }); </script>';
		}
	}

	/********************************************************************************************************
	 * DROIT D'AJOUTER UNE NOUVELLE CATEGORIE : ADMIN / USERS + OPTION ACTIVÉE
	 ********************************************************************************************************/
	public static function addRight()
	{
		return (Ctrl::$curUser->isSpaceAdmin() || (Ctrl::$curUser->isUser() && Ctrl::$curSpace->moduleOptionEnabled(static::moduleName,static::optionAdminAddCategory)==false));
	}

	/********************************************************************************************************
	 * SURCHARGE : SUPPRESSION DE L'OBJET
	 ********************************************************************************************************/
	public function delete()
	{
		if($this->deleteRight()){
			Db::query("UPDATE ".static::dbParentTable." SET ".static::dbParentField."=NULL WHERE ".static::dbParentField."=".$this->_id);
			parent::delete();
		}
	}
}