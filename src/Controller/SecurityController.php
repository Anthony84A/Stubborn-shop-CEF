<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use PhpParser\Node\Name;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

final class SecurityController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        VerifyEmailHelperInterface $verifyEmailHelper
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashedPassword);
            $user->setRoles(['ROLE_USER']);
            $user->setIsVerified(false);

            $entityManager->persist($user);
            $entityManager->flush();

            // Générer un lien signé pour la confirmation d'email
            $signatureComponents = $verifyEmailHelper->generateSignature(
                'app_verify_email', 
                $user->getId(),
                $user->getEmail(),
                ['id' => $user->getId()]
            );

            $confirmationLink = $signatureComponents->getSignedUrl();

            // Création de l'email
            $email = (new Email())
                ->from('noreply@stubborn-shop.local')
                ->to($user->getEmail())
                ->subject('Confirmation de votre inscription')
                ->html('<p>Merci pour votre inscription.<br>' .
                    'Cliquez <a href="' . $confirmationLink . '">ici pour activer votre compte</a>.</p>');

            try {
                $mailer->send($email);
                $this->addFlash('success', 'Un email de confirmation a été envoyé. Consultez votre dossier d’emails.');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de l\'envoi du mail : ' . $e->getMessage());
            }

            return $this->redirectToRoute('app_home');
        }

        if ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', 'Le formulaire contient des erreurs. Veuillez vérifier les informations.');
        }

        return $this->render('security/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyEmail(
        Request $request,
        EntityManagerInterface $entityManager,
        VerifyEmailHelperInterface $verifyEmailHelper
    ): Response {
        $id = $request->get('id');

        if (!$id) {
            throw $this->createNotFoundException('ID utilisateur manquant.');
        }

        $user = $entityManager->getRepository(User::class)->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        try {
            
            $verifyEmailHelper->validateEmailConfirmationFromRequest(
                $request,
                $user->getId(),
                $user->getEmail()
            );

            $user->setIsVerified(true);
            $entityManager->flush();

            $this->addFlash('success', 'Votre compte a été activé avec succès ! Vous pouvez maintenant vous connecter.');
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('error', 'Le lien de confirmation est invalide ou expiré.');
            return $this->redirectToRoute('app_register');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \Exception('Cette méthode peut être vide - elle est interceptée par le firewall.');
    }
}
