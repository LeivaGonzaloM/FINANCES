<?php

namespace App\Controller\Admin;

use App\Entity\Persona;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class PersonaCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Persona::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Perfil')
            ->setEntityLabelInPlural('Perfiles')
            ->setDefaultSort(['apellido' => 'ASC', 'nombre' => 'ASC'])
            ->setSearchFields(['nombre', 'apellido', 'dni', 'telefono', 'razonSocial']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield AssociationField::new('user', 'Usuario Asociado'),
            yield TextField::new('nombre', 'Nombre'),
            yield TextField::new('apellido', 'Apellido'),
            yield TextField::new('dni', 'DNI'),
            yield ChoiceField::new('tipoPerfil', 'Tipo de Perfil')->setChoices([
                'Personal' => 'personal',
                'Empresarial' => 'empresarial',
            ]),
            yield TextField::new('telefono', 'Teléfono')->hideOnIndex(),
            yield TextField::new('direccion', 'Dirección')->hideOnIndex(),
            yield ImageField::new('fotoPerfil', 'Foto de Perfil')
                ->setBasePath('uploads/perfiles')
                ->setUploadDir('public/uploads/perfiles')
                ->setUploadedFileNamePattern('[randomhash].[extension]')
                ->mimeTypes('image/jpeg,image/png,image/webp', 'Usá una imagen JPEG, PNG o WebP.')
                ->maxSize('2M', 'La imagen no debe superar los 2 MB.')
                ->setRequired(false)
                ->hideOnIndex(),
            yield TextField::new('razonSocial', 'Razón Social')->hideOnIndex(),
        ];
    }
}
